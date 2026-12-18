#!/bin/bash

BASE="http://localhost:8000/api/v1"

mkdir -p tests/resultats

echo "Test 1 : Liste des prêts"
curl -sS "$BASE/commandes" > tests/resultats/v1_liste.json

echo "Test 2 : Détail du prêt 1"
curl -sS "$BASE/commandes/1" > tests/resultats/v1_une.json

echo "Test 3 : Prêt inexistant"
curl -sS "$BASE/commandes/999999" > tests/resultats/v1_404.json

echo "Test 4 : Création avec des données invalides"
curl -sS -X POST "$BASE/commandes" \
-H "Content-Type: application/json" \
-d '{"id_livre":-1,"id_utilisateur":0}' \
> tests/resultats/v1_creation_invalide.json

echo "Test 5 : Création avec un JSON invalide"
curl -sS -X POST "$BASE/commandes" \
-H "Content-Type: application/json" \
-d 'ceci_n_est_pas_du_json' \
> tests/resultats/v1_json_invalide.json

echo "Test 6 : Modification d'un prêt inexistant"
curl -sS -X PUT "$BASE/commandes/999999" \
-H "Content-Type: application/json" \
-d '{"statut":"rendu"}' \
> tests/resultats/v1_modification_404.json

echo "Test 7 : Suppression d'un prêt inexistant"
curl -sS -X DELETE "$BASE/commandes/999999" \
> tests/resultats/v1_suppression_404.json

echo ""
echo "Tests v1 terminés."
echo "Résultats enregistrés dans tests/resultats/"