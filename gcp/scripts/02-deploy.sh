#!/usr/bin/env bash
set -euo pipefail

PROJECT_ID="${PROJECT_ID:-$(gcloud config get-value project 2>/dev/null || true)}"
REGION="${REGION:-asia-south1}"

if [[ -z "${PROJECT_ID}" ]]; then
  echo "Run: gcloud config set project YOUR_PROJECT_ID"
  exit 1
fi

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"

echo "Project: ${PROJECT_ID}"
echo "Deploying from: ${ROOT_DIR}"

gcloud builds submit \
  --project "${PROJECT_ID}" \
  --config "${ROOT_DIR}/gcp/cloudbuild.yaml" \
  "${ROOT_DIR}"

gcloud run services add-iam-policy-binding kaana-tracker \
  --project "${PROJECT_ID}" \
  --region "${REGION}" \
  --member="allUsers" \
  --role="roles/run.invoker" \
  --quiet >/dev/null 2>&1 || true

URL="$(gcloud run services describe kaana-tracker \
  --project "${PROJECT_ID}" \
  --region "${REGION}" \
  --format='value(status.url)' 2>/dev/null || true)"

echo
echo "Deploy complete."
if [[ -n "${URL}" ]]; then
  echo "Cloud Run URL: ${URL}"
  echo "Run install once: ${URL}/install.php"
  echo "Then delete install.php from the server."
fi
echo
echo "Map subdomain: bash gcp/scripts/03-map-subdomain.sh"
