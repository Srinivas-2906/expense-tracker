#!/usr/bin/env bash
set -euo pipefail

# Attach kaana-tracker Cloud Run service to the existing kaana.in load balancer
# as a subdomain (default: tracker.kaana.in).

PROJECT_ID="${PROJECT_ID:-$(gcloud config get-value project 2>/dev/null || true)}"
REGION="${REGION:-asia-south1}"
SERVICE_NAME="${SERVICE_NAME:-kaana-tracker}"
ROOT_DOMAIN="${ROOT_DOMAIN:-kaana.in}"
SUBDOMAIN="${SUBDOMAIN:-tracker}"
URL_MAP="${URL_MAP:-kaana-web-map-multi}"
HTTPS_PROXY="${HTTPS_PROXY:-kaana-web-https-proxy-classic}"
LB_IP_NAME="${LB_IP_NAME:-kaana-web-ip}"

FULL_DOMAIN="${SUBDOMAIN}.${ROOT_DOMAIN}"
NEG_NAME="kaana-tracker-neg"
BACKEND="kaana-tracker-backend"
PATH_MATCHER="tracker"

if [[ -z "${PROJECT_ID}" ]]; then
  echo "Run: gcloud config set project YOUR_PROJECT_ID"
  exit 1
fi

gcloud config set project "${PROJECT_ID}" >/dev/null

echo "Mapping ${FULL_DOMAIN} -> Cloud Run ${SERVICE_NAME}"

echo "==> Serverless NEG..."
gcloud compute network-endpoint-groups describe "${NEG_NAME}" --region "${REGION}" >/dev/null 2>&1 || \
  gcloud compute network-endpoint-groups create "${NEG_NAME}" \
    --region "${REGION}" \
    --network-endpoint-type serverless \
    --cloud-run-service "${SERVICE_NAME}"

echo "==> Backend service..."
gcloud compute backend-services describe "${BACKEND}" --global >/dev/null 2>&1 || \
  gcloud compute backend-services create "${BACKEND}" --global --protocol=HTTP

gcloud compute backend-services add-backend "${BACKEND}" --global \
  --network-endpoint-group "${NEG_NAME}" \
  --network-endpoint-group-region "${REGION}" >/dev/null 2>&1 || true

echo "==> URL map host rule..."
if ! gcloud compute url-maps describe "${URL_MAP}" --format='yaml(hostRules)' | grep -q "${FULL_DOMAIN}"; then
  gcloud compute url-maps add-path-matcher "${URL_MAP}" \
    --path-matcher-name="${PATH_MATCHER}" \
    --default-service="${BACKEND}" \
    --new-hosts="${FULL_DOMAIN}" 2>/dev/null || \
  gcloud compute url-maps add-host-rule "${URL_MAP}" \
    --hosts="${FULL_DOMAIN}" \
    --path-matcher-name="${PATH_MATCHER}"
fi

echo "==> SSL certificate (add domain to proxy)..."
CERT_NAME="kaana-tracker-cert"
gcloud compute ssl-certificates describe "${CERT_NAME}" --global >/dev/null 2>&1 || \
  gcloud compute ssl-certificates create "${CERT_NAME}" \
    --global \
    --domains="${FULL_DOMAIN}"

gcloud compute target-https-proxies update "${HTTPS_PROXY}" \
  --global \
  --ssl-certificates=kaana-all-cert,faralin-cert,kaana-tracker-cert

LB_IP="$(gcloud compute addresses describe "${LB_IP_NAME}" --global --format='value(address)')"

echo
echo "DONE."
echo
echo "Add DNS record at your registrar:"
echo "  Type: A"
echo "  Host: ${SUBDOMAIN}"
echo "  Value: ${LB_IP}"
echo
echo "For kaanatracker.xyz instead, re-run with:"
echo "  ROOT_DOMAIN=kaanatracker.xyz SUBDOMAIN=@ bash gcp/scripts/03-map-subdomain.sh"
echo
echo "After DNS propagates, visit:"
echo "  https://${FULL_DOMAIN}/install.php"
echo
echo "Check SSL:"
echo "  gcloud compute ssl-certificates describe ${CERT_NAME} --global --format='yaml(managed.status,managed.domainStatus)'"
