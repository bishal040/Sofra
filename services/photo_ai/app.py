"""
Optional Python + Flask stock-photo detection microservice for Sofra (SRS §2.5, §3.2, F-17).
Off by default in Laravel (`SOFRA_PHOTO_AI_ENABLED=false`).
Communicates exclusively over REST (`POST /classify`) with `App\Services\Drivers\FlaskPhotoClassifier`.
"""

from io import BytesIO
from flask import Flask, jsonify, request
from PIL import Image, ExifTags

app = Flask(__name__)


def evaluate_image_heuristics(raw_bytes: bytes) -> tuple[bool, float]:
    """
    Lightweight EXIF + aspect/watermark-margin heuristic for demo stock-photo flagging.
    Camera-captured photos typically carry EXIF Make/Model/DateTimeOriginal metadata,
    whereas downloaded stock images are stripped and have uniform white/solid borders
    or high-resolution studio dimensions.
    """
    with Image.open(BytesIO(raw_bytes)) as img:
        exif = img.getexif() or {}
        tag_names = {ExifTags.TAGS.get(k, k) for k in exif.keys()}
        has_camera_exif = bool({"Make", "Model", "DateTimeOriginal"} & tag_names)
        width, height = img.size

        score = 0.15
        if not has_camera_exif:
            score += 0.35
        if width >= 1600 and height >= 1000 and not has_camera_exif:
            score += 0.30

        rgb = img.convert("RGB")
        corners = [
            rgb.getpixel((0, 0)),
            rgb.getpixel((width - 1, 0)),
            rgb.getpixel((0, height - 1)),
            rgb.getpixel((width - 1, height - 1)),
        ]
        if all(all(ch >= 250 for ch in px) for px in corners):
            score += 0.20

        confidence = round(min(0.99, score), 2)
        return confidence >= 0.75, confidence


@app.get("/health")
def health():
    return jsonify({"status": "ok", "service": "sofra-photo-ai"})


@app.post("/classify")
def classify():
    if "photo" not in request.files:
        return jsonify({"is_stock_photo": False, "confidence": 0.0, "error": "missing photo"}), 400

    raw = request.files["photo"].read()
    try:
        is_stock, confidence = evaluate_image_heuristics(raw)
    except Exception:
        return jsonify({"is_stock_photo": False, "confidence": 0.0}), 200

    return jsonify({"is_stock_photo": is_stock, "confidence": confidence})


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5001)
