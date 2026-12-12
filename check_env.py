import sys
import pandas as pd
import numpy as np
import sklearn
import flask
from sklearn.metrics.pairwise import cosine_similarity

print("Python:", sys.version.split()[0])
print("pandas:", pd.__version__)
print("numpy:", np.__version__)
print("scikit-learn:", sklearn.__version__)
print("flask:", flask.__version__)

a = np.array([[1, 0, 1, 1]])
b = np.array([[1, 0, 0, 1]])
print("Cosine similarity:", round(float(cosine_similarity(a, b)[0][0]), 3))