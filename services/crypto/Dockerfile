FROM python:3.13-slim

WORKDIR /app

COPY app.py .

ENV CRYPTO_HOST=0.0.0.0
ENV CRYPTO_PORT=8090
ENV CRYPTO_KEY_DIR=/app/keys

VOLUME ["/app/keys"]
EXPOSE 8090

CMD ["python", "app.py"]
