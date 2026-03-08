import os
from contextlib import asynccontextmanager
from typing import Any, AsyncGenerator, Dict, List, Optional

import asyncpg


class Database:
    """AsyncPG wrapper for PostgreSQL."""

    def __init__(self, dsn: Optional[str] = None, min_size: int = 5, max_size: int = 20) -> None:
        self._dsn = dsn or os.environ.get("DATABASE_URL")
        self._min_size = min_size
        self._max_size = max_size
        self._pool: Optional[asyncpg.pool.Pool] = None

    async def connect(self) -> None:
        if not self._dsn:
            raise RuntimeError("DATABASE_URL environment variable is not set.")
        self._pool = await asyncpg.create_pool(
            dsn=self._dsn, min_size=self._min_size, max_size=self._max_size
        )

    async def close(self) -> None:
        if self._pool is not None:
            await self._pool.close()
            self._pool = None

    @asynccontextmanager
    async def get_connection(self) -> AsyncGenerator[asyncpg.Connection, None]:
        if self._pool is None:
            await self.connect()
        assert self._pool is not None  # for type checkers
        async with self._pool.acquire() as conn:
            yield conn

    async def execute(self, query: str, *args: Any) -> str:
        """Execute a statement and return the status (e.g., INSERT/UPDATE)."""
        if self._pool is None:
            await self.connect()
        assert self._pool is not None
        async with self._pool.acquire() as conn:
            return await conn.execute(query, *args)

    async def fetch(self, query: str, *args: Any) -> List[Dict[str, Any]]:
        if self._pool is None:
            await self.connect()
        assert self._pool is not None
        async with self._pool.acquire() as conn:
            rows = await conn.fetch(query, *args)
            return [dict(row) for row in rows]

    async def fetchrow(self, query: str, *args: Any) -> Optional[Dict[str, Any]]:
        if self._pool is None:
            await self.connect()
        assert self._pool is not None
        async with self._pool.acquire() as conn:
            row = await conn.fetchrow(query, *args)
            return dict(row) if row is not None else None
