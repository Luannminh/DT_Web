FROM dtlab-runtime:php-1
WORKDIR /app
LABEL vn.upbase.lab="1b"
LABEL vn.upbase.version="1b-v1"
COPY release.txt /usr/local/share/dt-release.txt
USER 24002:24002
EXPOSE 8000
CMD ["dt-start"]
