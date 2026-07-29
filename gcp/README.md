# Kaana Tracker — GCP deployment

Host the PHP expense tracker on **Cloud Run + Cloud SQL MySQL**.

Default subdomain: **`https://tracker.kaana.in`**

## One-time setup

```bash
cd /Users/srinivas/expense-tracker
chmod +x gcp/scripts/*.sh
gcloud config set project kaana-prod
bash gcp/scripts/01-bootstrap.sh
```

Creates:
- Artifact Registry repo (`kaana`)
- Cloud SQL MySQL (`kaana-tracker-mysql`, db-f1-micro)
- Database `expense_tracker` + user `tracker`
- Secret `kaana-tracker-db-password`

## Deploy

### Auto-deploy (recommended)

Push to **`main`** on GitHub → GitHub Actions runs → Cloud Build → Cloud Run.

Repo: https://github.com/Srinivas-2906/expense-tracker

Check deploy status: **GitHub → Actions → Deploy** (green ✓ = live).

### Manual deploy

```bash
bash gcp/scripts/02-deploy.sh
```

## Map subdomain

Uses the existing `kaana.in` load balancer (`34.36.130.96`):

```bash
bash gcp/scripts/03-map-subdomain.sh
```

Add DNS at Namecheap / your registrar:

| Type | Host | Value |
|------|------|-------|
| A | `tracker` | `34.36.130.96` |

## First run

1. Visit `https://tracker.kaana.in/install.php` (new installs)
2. Creates tables + default login (`kaana` / `Kaana@123`)
3. **Delete `install.php`** after setup

## Upgrade existing install (business tracker)

If the app was already live with sample expense data:

1. Deploy the latest code (push to `main`)
2. Log in and visit **`/migrate.php`** once
3. Confirms new tables (clusters, work, whiteboards, discussions) and **clears all transactions**
4. **Delete `migrate.php`** after running

## Use kaanatracker.xyz instead

Switch Namecheap to BasicDNS, then:

```bash
# Apex domain (kaanatracker.xyz)
ROOT_DOMAIN=kaanatracker.xyz SUBDOMAIN=www bash gcp/scripts/03-map-subdomain.sh
```

Add A record `@` → `34.36.130.96` at Namecheap.

## Cost estimate

| Resource | ~Monthly |
|----------|----------|
| Cloud Run (low traffic) | $0–5 |
| Cloud SQL db-f1-micro | ~$9 |
| Load balancer (shared) | already running |

## Local dev

```bash
php -S localhost:8000
# Set DB_HOST, DB_NAME, DB_USER, DB_PASS env vars or edit config/database.php defaults
```
