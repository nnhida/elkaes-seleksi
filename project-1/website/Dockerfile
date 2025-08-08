# Gunakan image Nginx sebagai base image
FROM nginx:latest

# Copy file HTML dan CSS ke direktori Nginx di dalam container
COPY . /usr/share/nginx/html

# Expose port 80 untuk akses HTTP
EXPOSE 80

# Perintah default untuk menjalankan Nginx
CMD ["nginx", "-g", "daemon off;"]
