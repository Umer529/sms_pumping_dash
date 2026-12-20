FROM node:22-alpine
WORKDIR /srv
COPY package.json package-lock.json ./
RUN npm ci --omit=dev --no-audit --no-fund
COPY index.js ./
# The linked-device session lives in the wa_auth volume, never in the image or the repo.
RUN mkdir -p /data && chown node:node /data
USER node
CMD ["node", "index.js"]
