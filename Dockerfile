FROM node:22-bookworm-slim AS frontend

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run react:build

FROM php:8.3-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates libonig-dev \
    && docker-php-ext-install mbstring pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/task
COPY . .
COPY --from=frontend /app/assets/react ./assets/react
COPY --from=frontend /app/styles/app.bundle.css ./styles/app.bundle.css

ENV KOREISHA_DB_PORT=4000 \
    KOREISHA_DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt \
    KOREISHA_SESSION_DRIVER=database \
    KOREISHA_BACKUP_DIR=/tmp/koreisha-backups \
    KOREISHA_REPORT_DIR=/tmp/koreisha-reports \
    KOREISHA_PROFILE_PHOTO_DIR=/tmp/koreisha-profile-photos

EXPOSE 80
CMD ["sh", "-c", "exec php -S 0.0.0.0:${PORT:-80} -t /var/task /var/task/router.php"]
