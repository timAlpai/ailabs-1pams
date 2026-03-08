import os
from typing import Optional

from dotenv import load_dotenv
from pydantic import BaseSettings


load_dotenv()


class Settings(BaseSettings):
    DATABASE_URL: Optional[str] = None
    REDIS_URL: Optional[str] = None
    DISCORD_BOT_TOKEN: Optional[str] = None
    TELEGRAM_BOT_TOKEN: Optional[str] = None
    DB_MAX_CONNECTIONS: int = 10
    REDIS_MAX_CONNECTIONS: int = 20

    class Config:
        env_file = ".env"


def load_config() -> Settings:
    return Settings()
