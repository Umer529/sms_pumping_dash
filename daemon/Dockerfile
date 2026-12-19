FROM node:22-alpine

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --only=production

COPY index.js .

EXPOSE 2775

CMD ["npm", "start"]
