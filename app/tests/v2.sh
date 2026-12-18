#!/bin/bash

BASE="http://localhost:8000/api/v2"

mkdir -p tests/resultats

echo "Test 1 : Liste des prêts"
curl -sS "$BASE/commandes" > tests/resultats/v2_liste.json

echo "Test 2 : Liste avec pagination"
curl -sS "$BASE/commandes?page=1&limite=1" > tests/resultats/v2_pagination.json

echo "Test 3 : Filtrage par statut"
curl -sS "$BASE/commandes?statut=en_cours" > tests/resultats/v2_filtre.json

echo "Test 4 : Détail du prêt 1"
curl -sS "$BASE/commandes/1" > tests/resultats/v2_une.json

echo "Test 5 : Prêt inexistant"
curl -sS "$BASE/commandes/999999" > tests/resultats/v2_404.json

echo "Test 6 : Route API inexistante"
curl -sS "$BASE/route-inexistante" > tests/resultats/v2_route_404.json

echo "Test 7 : Création avec des données invalides"
curl -sS -X POST "$BASE/commandes" \
-H "Content-Type: application/json" \
-d '{"id_livre":-1,"id_utilisateur":0}' \
> tests/resultats/v2_creation_invalide.json

echo "Test 8 : Création avec un JSON invalide"
curl -sS -X POST "$BASE/commandes" \
-H "Content-Type: application/json" \
-d 'ceci_n_est_pas_du_json' \
> tests/resultats/v2_json_invalide.json

echo "Test 9 : Modification d'un prêt inexistant"
curl -sS -X PUT "$BASE/commandes/999999" \
-H "Content-Type: application/json" \
-d '{"statut":"rendu"}' \
> tests/resultats/v2_modification_404.json

echo "Test 10 : Suppression d'un prêt inexistant"
curl -sS -X DELETE "$BASE/commandes/999999" \
> tests/resultats/v2_suppression_404.json

echo ""
echo "Tests v2 terminés."
echo "Résultats enregistrés dans tests/resultats/"