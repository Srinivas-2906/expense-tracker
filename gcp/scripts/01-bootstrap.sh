#!/usr/bin/env bash
set -euo pipefail

PROJECT_ID="${PROJECT_ID:-$(gcloud config get-value project 2>/dev/null || true)}"
REGION="${REGION:-asia-south1}"
AR_REPO="${ARTIFACT_REPO:-kaana}"
SQL_INSTANCE="${SQL_INSTANCE:-kaana-tracker-mysql}"
DB_NAME="${DB_NAME:-expense_tracker}"
DB_USER="${DB_USER:-tracker}"
SECRET_NAME="${SECRET_NAME:-kaana-tracker-db-password}"

if [[ -z "${PROJECT_ID}" ]]; then
  echo "Run: gcloud config set project YOUR_PROJECT_ID"
  exit 1
fi

PROJECT_NUMBER="$(gcloud projects describe "${PROJECT_ID}" --format='value(projectNumber)')"
CB_SA="${PROJECT_NUMBER}@cloudbuild.gserviceaccount.com"
RUN_SA="${PROJECT_NUMBER}-compute@developer.gserviceaccount.com"
SQL_CONNECTION="${PROJECT_ID}:${REGION}:${SQL_INSTANCE}"

echo "Project:       ${PROJECT_ID}"
echo "Region:        ${REGION}"
echo "SQL instance:  ${SQL_INSTANCE}"
echo "Connection:    ${SQL_CONNECTION}"

gcloud config set project "${PROJECT_ID}" >/dev/null

echo "==> Enabling APIs..."
gcloud services enable \
  run.googleapis.com \
  cloudbuild.googleapis.com \
  artifactregistry.googleapis.com \
  sqladmin.googleapis.com \
  secretmanager.googleapis.com \
  compute.googleapis.com \
  --project="${PROJECT_ID}"

echo "==> Artifact Registry..."
if ! gcloud artifacts repositories describe "${AR_REPO}" --location "${REGION}" >/dev/null 2>&1; then
  gcloud artifacts repositories create "${AR_REPO}" \
    --repository-format=docker \
    --location="${REGION}" \
    --description="Kaana container images"
fi

echo "==> Cloud SQL MySQL (db-f1-micro)..."
if ! gcloud sql instances describe "${SQL_INSTANCE}" >/dev/null 2>&1; then
  ROOT_PASS="$(openssl rand -base64 24 | tr -d '/+=' | head -c 24)"
  gcloud sql instances create "${SQL_INSTANCE}" \
    --database-version=MYSQL_8_0 \
    --tier=db-f1-micro \
    --region="${REGION}" \
    --root-password="${ROOT_PASS}" \
    --storage-auto-increase \
    --backup-start-time=04:00
  echo "Cloud SQL root password (save securely): ${ROOT_PASS}"
else
  echo "Instance ${SQL_INSTANCE} already exists."
fi

echo "==> Database and user..."
gcloud sql databases describe "${DB_NAME}" --instance="${SQL_INSTANCE}" >/dev/null 2>&1 || \
  gcloud sql databases create "${DB_NAME}" --instance="${SQL_INSTANCE}"

if ! gcloud secrets describe "${SECRET_NAME}" >/dev/null 2>&1; then
  DB_PASS="$(openssl rand -base64 24 | tr -d '/+=' | head -c 24)"
  echo -n "${DB_PASS}" | gcloud secrets create "${SECRET_NAME}" --data-file=-
else
  echo "Secret ${SECRET_NAME} already exists (not rotated)."
  DB_PASS="$(gcloud secrets versions access latest --secret="${SECRET_NAME}")"
fi

gcloud sql users list --instance="${SQL_INSTANCE}" --format='value(name)' | grep -qx "${DB_USER}" || \
  gcloud sql users create "${DB_USER}" \
    --instance="${SQL_INSTANCE}" \
    --password="${DB_PASS}"

echo "==> IAM for Cloud Build + Cloud Run..."
for role in roles/run.admin roles/iam.serviceAccountUser; do
  gcloud projects add-iam-policy-binding "${PROJECT_ID}" \
    --member="serviceAccount:${CB_SA}" \
    --role="${role}" \
    --condition=None >/dev/null 2>&1 || true
done

for role in roles/cloudsql.client roles/secretmanager.secretAccessor; do
  gcloud projects add-iam-policy-binding "${PROJECT_ID}" \
    --member="serviceAccount:${RUN_SA}" \
    --role="${role}" \
    --condition=None >/dev/null 2>&1 || true
done

echo
echo "Bootstrap complete."
echo "Next: bash gcp/scripts/02-deploy.sh"
