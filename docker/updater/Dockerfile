# Kleines Image mit git + Docker CLI + Compose-Plugin
FROM docker:27-cli
RUN apk add --no-cache git bash tzdata
COPY update.sh /update.sh
RUN chmod +x /update.sh
ENTRYPOINT ["/update.sh"]
