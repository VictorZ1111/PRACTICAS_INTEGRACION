FROM alpine:3.22
RUN apk add --no-cache curl netcat-openbsd
COPY comprobar-puerto.sh /usr/local/bin/comprobar-puerto
# Normaliza el fin de linea si el checkout se realiza en Windows.
RUN sed -i 's/\r$//' /usr/local/bin/comprobar-puerto \
    && chmod +x /usr/local/bin/comprobar-puerto
CMD ["tail", "-f", "/dev/null"]
