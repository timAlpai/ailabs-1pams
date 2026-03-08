from __future__ import annotations

from dataclasses import dataclass
from datetime import datetime
from typing import Optional

from pydantic import BaseModel, Field


class Member(BaseModel):
    id: int
    username: str
    discord_id: Optional[str] = None
    telegram_id: Optional[str] = None
    created_at: Optional[datetime] = None

    class Config:
        orm_mode = True


class Subscription(BaseModel):
    user_id: int
    plan: str
    active: bool = True
    expires_at: Optional[datetime] = None

    class Config:
        orm_mode = True


@dataclass
class MemberData:
    user_id: int
    username: str
    created_at: datetime


@dataclass
class SubscriptionData:
    user_id: int
    plan: str
    active: bool
    expires_at: Optional[datetime]
