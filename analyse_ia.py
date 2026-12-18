import mysql.connector
import sys

print("=== TEST DE CONNEXION BDD ===")

try:
    print("Tentative de connexion à MySQL...")
    db = mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="ethiccam_db"
    )
    print("✔ SUCCÈS ! La connexion fonctionne.")
    db.close()
except Exception as e:
    print(f"❌ ERREUR DIRECTE : {e}")
    
print("=== FIN DU TEST ===")