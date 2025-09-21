import os
import io
import pickle
import traceback
import warnings
warnings.filterwarnings('ignore')

import numpy as np
from PIL import Image
from flask import Flask, request, jsonify
from typing import Dict, Any, List

# Handle TensorFlow import
try:
    import tensorflow as tf
    tf.get_logger().setLevel('ERROR')
    from tensorflow.keras.models import model_from_json
    from tensorflow.keras.preprocessing.image import img_to_array
    TF_AVAILABLE = True
except ImportError as e:
    print(f"TensorFlow import failed: {e}")
    TF_AVAILABLE = False

# Configuration
MODEL_DIR = os.environ.get("MODEL_DIR", "models")
CATEGORY_MODEL_PATH = os.path.join(MODEL_DIR, "category_model.pkl")
TYPE_MODEL_PATH = os.path.join(MODEL_DIR, "type_model.pkl")
GRADE_MODEL_PATH = os.path.join(MODEL_DIR, "grade_model.pkl")

IMAGE_SIZE = (224, 224)
ALLOWED_EXTENSIONS = {"jpg", "jpeg", "png"}

# Labels from your training
CATEGORY_LABELS = {
    0: "point-like corneal ulcers",
    1: "point-flaky mixed corneal ulcers", 
    2: "flaky corneal ulcers"
}

TYPE_LABELS = {
    0: "No ulcer of the corneal epithelium",
    1: "Micro punctate",
    2: "Macro punctate", 
    3: "Coalescent macro punctate",
    4: "Patch (>=1 mm)"
}

GRADE_LABELS = {
    0: "No ulcer of the corneal epithelium",
    1: "Corneal ulcers involve only one surrounding quadrant",
    2: "Corneal ulcers involve two surrounding quadrants",
    3: "Corneal ulcers involve three or four surrounding quadrants", 
    4: "Corneal ulcers involve the central optical zone of the cornea"
}

app = Flask(__name__)

def allowed_file(filename: str) -> bool:
    """Fixed: Check if file extension is allowed"""
    if not filename or "." not in filename:
        return False
    extension = filename.rsplit(".", 1)[1].lower()
    return extension in ALLOWED_EXTENSIONS

def preprocess_image(pil_img: Image.Image) -> np.ndarray:
    """Preprocess PIL image to match training format"""
    img = pil_img.convert("RGB").resize(IMAGE_SIZE)
    arr = np.array(img, dtype=np.float32) / 255.0
    return np.expand_dims(arr, axis=0)

def load_model_safe(path: str):
    """Safe model loading with error handling"""
    if not os.path.exists(path):
        raise FileNotFoundError(f"Model file not found: {path}")
    
    try:
        with open(path, 'rb') as f:
            obj = pickle.load(f)
        
        if isinstance(obj, dict) and "arch_json" in obj:
            model = model_from_json(obj["arch_json"])
            model.set_weights(obj["weights"])
            return model
        else:
            return obj
            
    except Exception as e:
        raise Exception(f"Failed to load model {path}: {str(e)}")

# Initialize models
READY = False
LOAD_ERROR = None
category_model = type_model = grade_model = None

if TF_AVAILABLE:
    try:
        print("Loading models...")
        category_model = load_model_safe(CATEGORY_MODEL_PATH)
        type_model = load_model_safe(TYPE_MODEL_PATH)
        grade_model = load_model_safe(GRADE_MODEL_PATH)
        READY = True
        print("✓ All models loaded successfully!")
    except Exception as e:
        LOAD_ERROR = str(e)
        print(f"Model loading failed: {LOAD_ERROR}")
else:
    LOAD_ERROR = "TensorFlow not available"

@app.route("/health", methods=["GET"])
def health():
    return jsonify({
        "ready": READY,
        "tensorflow_available": TF_AVAILABLE,
        "tensorflow_version": tf.__version__ if TF_AVAILABLE else None,
        "models": {
            "category": os.path.basename(CATEGORY_MODEL_PATH),
            "type": os.path.basename(TYPE_MODEL_PATH),
            "grade": os.path.basename(GRADE_MODEL_PATH)
        },
        "error": LOAD_ERROR
    }), 200 if READY else 503

@app.route("/predict", methods=["POST"])
def predict():
    if not READY:
        return jsonify({
            "error": "Service not ready", 
            "details": LOAD_ERROR
        }), 503

    if "file" not in request.files:
        return jsonify({"error": "No file provided. Use key 'file' in form-data"}), 400

    file = request.files["file"]
    if not file.filename or not allowed_file(file.filename):
        return jsonify({
            "error": f"Invalid file type. Allowed extensions: {list(ALLOWED_EXTENSIONS)}",
            "received_filename": file.filename
        }), 400

    try:
        # Load and preprocess image
        pil_img = Image.open(file.stream)
        img_batch = preprocess_image(pil_img)

        # Get predictions
        cat_probs = category_model.predict(img_batch, verbose=0)[0]
        type_probs = type_model.predict(img_batch, verbose=0)[0]  
        grade_probs = grade_model.predict(img_batch, verbose=0)[0]

        # Get top predictions
        cat_idx = int(np.argmax(cat_probs))
        type_idx = int(np.argmax(type_probs))
        grade_idx = int(np.argmax(grade_probs))

        # Clinical triage logic
        urgent = grade_idx >= 3 or type_idx >= 3
        
        result = {
            "predictions": {
                "category": {
                    "index": cat_idx,
                    "label": CATEGORY_LABELS.get(cat_idx, f"Unknown-{cat_idx}"),
                    "confidence": float(np.max(cat_probs)),
                    "all_probabilities": {
                        CATEGORY_LABELS[i]: float(cat_probs[i]) 
                        for i in range(len(cat_probs))
                    }
                },
                "type": {
                    "index": type_idx,
                    "label": TYPE_LABELS.get(type_idx, f"Unknown-{type_idx}"),
                    "confidence": float(np.max(type_probs)),
                    "all_probabilities": {
                        TYPE_LABELS[i]: float(type_probs[i]) 
                        for i in range(len(type_probs))
                    }
                },
                "grade": {
                    "index": grade_idx,
                    "label": GRADE_LABELS.get(grade_idx, f"Unknown-{grade_idx}"),
                    "confidence": float(np.max(grade_probs)),
                    "all_probabilities": {
                        GRADE_LABELS[i]: float(grade_probs[i]) 
                        for i in range(len(grade_probs))
                    }
                }
            },
            "clinical_assessment": {
                "urgency": "HIGH" if urgent else "MODERATE" if (type_idx >= 2 or grade_idx >= 2) else "LOW",
                "recommendation": "Urgent ophthalmology referral" if urgent else "Routine ophthalmology follow-up",
                "findings_summary": f"{CATEGORY_LABELS.get(cat_idx, 'Unknown')} - {TYPE_LABELS.get(type_idx, 'Unknown')} - {GRADE_LABELS.get(grade_idx, 'Unknown')}",
                "disclaimer": "AI prediction for clinical decision support only. Not for diagnostic use."
            }
        }
        
        return jsonify(result), 200
        
    except Exception as e:
        traceback.print_exc()
        return jsonify({
            "error": "Prediction failed", 
            "details": str(e),
            "filename": file.filename
        }), 500

if __name__ == "__main__":
    print(f"Starting OptiVision API")
    print(f"Models ready: {READY}")
    print(f"TensorFlow: {tf.__version__ if TF_AVAILABLE else 'Not available'}")
    
    app.run(host="127.0.0.1", port=5000, debug=True)
