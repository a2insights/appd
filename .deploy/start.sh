#!/bin/bash
set -e

mkdir -p /app/storage/logs
mkdir -p /app/storage/framework/sessions
mkdir -p /app/storage/framework/views
mkdir -p /app/storage/framework/cache
chmod -R 775 /app/storage /app/bootstrap/cache

mkdir -p /etc/supervisor/conf.d /var/log/supervisor
cp /app/.deploy/supervisord.conf /etc/supervisord.conf
cp /app/.deploy/worker-frankenphp.conf /etc/supervisor/conf.d/
cp /app/.deploy/worker-laravel.conf /etc/supervisor/conf.d/
cp /app/.deploy/worker-schedule.conf /etc/supervisor/conf.d/

exec supervisord -c /etc/supervisord.conf -n
