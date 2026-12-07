#!/bin/sh
set -eu
if [ "$#" -ne 1 ] || [ -z "$1" ]; then
    echo "Uso: comprobar-puerto IP_INTERNA_POSTGRES" >&2
    exit 2
fi
echo "Cliente -> $1:5432 (IP real del contenedor PostgreSQL)"
if nc -z -v -w 3 "$1" 5432; then
    echo "ERROR: el cliente alcanzo el puerto reservado al backend."
    exit 1
else
    echo "RESTRICCION COMPROBADA: el cliente no pudo abrir la conexion TCP."
fi
