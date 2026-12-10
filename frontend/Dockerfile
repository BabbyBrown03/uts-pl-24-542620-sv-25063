# ---------- Tahap 1: build Vue.js dengan Node.js ----------
# Versi image dasar dikunci persis (bukan "latest" / "22-alpine").
FROM node:22.12.0-alpine3.21 AS build

WORKDIR /app

# package.json & package-lock.json disalin lebih dulu agar cache layer efisien.
COPY package.json package-lock.json ./

RUN npm ci

COPY . .

# URL API untuk build produksi di dalam Docker Compose.
ARG VITE_API_BASE_URL=/api
ENV VITE_API_BASE_URL=${VITE_API_BASE_URL}
ARG VITE_ADMIN_EMAIL=admin@inventaris.test
ENV VITE_ADMIN_EMAIL=${VITE_ADMIN_EMAIL}

RUN npm run build

# ---------- Tahap 2: sajikan hasil build dengan Nginx non-root ----------
# Varian "unprivileged": berjalan sebagai UID 101 (nginx) dan listen di 8080,
# sehingga container tidak perlu root hanya untuk mengikat port 80.
# Versi dikunci persis.
FROM nginxinc/nginx-unprivileged:1.31.7-alpine3.24

# Patch paket OS yang sudah tersedia perbaikannya (Trivy: HIGH/CRITICAL).
# Tanpa langkah ini, tag dasar yang dikunci masih membawa paket Alpine lama.
# Setelah upgrade, container kembali berjalan sebagai nginx (non-root).
USER root
RUN apk upgrade --no-cache

# Image final TIDAK berisi node_modules (hanya file statis hasil build).
# Kepemilikan file diserahkan ke user nginx lewat COPY --chown.
COPY --chown=nginx:nginx --from=build /app/dist /usr/share/nginx/html
COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf

USER nginx

EXPOSE 8080

CMD ["nginx", "-g", "daemon off;"]
