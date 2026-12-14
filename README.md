# dary_report

## Neonデータベースの設定

Neonの接続情報は `.env` に設定します。`.env.example` を `.env` にコピーし、
Neonの接続情報に置き換えてください。`.env` はGit管理対象外です。

```sh
cp -n .env.example .env
```

依存パッケージをインストールしてからアプリを起動してください。

```sh
pip install -r requirements.txt
```

## PHP版

PHP 8.1以上と PostgreSQL PDO 拡張が必要です。

```sh
cp -n .env.example .env
php -S 127.0.0.1:8000 index.php
```