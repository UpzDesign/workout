UPZ Training Log v2.3 — production deployment

Back up existing server files and workout-private directory first.
Copy hosting/workout/index.html to public_html/workout/index.html.
Keep existing public_html/workout-api/api.php and images unchanged. The included workout-api/api.php is an optional recovery copy only.
Do not replace workout-private/config.php, training.json, training-shara.json or exercises.json.
Open https://www.upzdesign.com/workout/ and test both accounts.
The frontend uses /workout-api/api.php on the same origin. Existing image URLs remain unchanged.
GitHub main remains the development version. Both frontends share live data; avoid experimental changes against production records.
