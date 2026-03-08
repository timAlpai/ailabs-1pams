import os
from typing import Any, Optional

try:
    import redis.asyncio as aioredis  # type: ignore
except Exception:  # pragma: no cover
    aioredis = None  # type: ignore


class RedisClient:
    """Async Redis client wrapper with simple operations."""

    def __init__(self, url: Optional[str] = None, max_connections: int = 20) -> None:
        if aioredis is None:  # pragma: no cover
            raise RuntimeError("redis.asyncio is required for RedisClient.")
        self._url = url or os.environ.get("REDIS_URL", "redis://localhost:6379/0")
        self._max_connections = max_connections
        self._redis: Optional[aioredis.Redis] = None

    async def connect(self) -> None:
        if self._redis is None:
            self._redis = aioredis.from_url(
                self._url,
                decode_responses=True,
                max_connections=self._max_connections,
            )

    async def get(self, key: str) -> Optional[str]:
        if self._redis is None:
            await self.connect()
        assert self._redis is not None
        return await self._redis.get(key)

    async def set(self, key: str, value: Any, ex: Optional[int] = None) -> bool:
        if self._redis is None:
            await self.connect()
        assert self._redis is not None
        return await self._redis.set(key, value, ex=ex)

    async def delete(self, key: str) -> int:
        if self._redis is None:
            await self.connect()
        assert self._redis is not None
        return await self._redis.delete(key)

    async def publish(self, channel: str, message: str) -> int:
        if self._redis is None:
            await self.connect()
        assert self._redis is not None
        return await self._redis.publish(channel, message)

    async def subscribe(self, channel: str) -> Any:
        if self._redis is None:
            await self.connect()
        assert self._redis is not None
        pubsub = self._redis.pubsub()
        await pubsub.subscribe(channel)
        return pubsub
