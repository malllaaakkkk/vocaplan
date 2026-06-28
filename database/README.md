# Database Setup

Run the schema first, then the seed file:

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

The app creates planners automatically for each user and date when `/api/bootstrap` is opened.
