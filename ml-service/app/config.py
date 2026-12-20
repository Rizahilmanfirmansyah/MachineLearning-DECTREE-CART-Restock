import os
from dataclasses import dataclass
from pathlib import Path

from dotenv import load_dotenv

load_dotenv()

BASE_DIR = Path(__file__).resolve().parent.parent


@dataclass(frozen=True)
class Settings:
    cart_ml_api_key: str = os.getenv("CART_ML_API_KEY", "cart-local-dev-key")
    artifact_dir: Path = Path(os.getenv("CART_ML_ARTIFACT_DIR", str(BASE_DIR / "artifacts")))

    def artifact_path(self, version: str) -> Path:
        return self.artifact_dir / f"{version}.joblib"


settings = Settings()
