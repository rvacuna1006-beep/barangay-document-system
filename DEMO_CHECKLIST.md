# Remote classroom demonstration checklist

1. Use fictitious applicant names, addresses, birth dates, and contact information. Do not test with real resident records.
2. Confirm authorized staff settings and privacy notice are configured; public requests must be **enabled** by the admin before the demo. Don't bypass settings or use a placeholder notice.
3. In project PowerShell start Laravel with `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start-laravel.ps1`.
4. In a **second PowerShell**, start tunnel with `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\start-remote-demo.ps1`.
5. Look for green `QR destination saved automatically` and keep both terminals open.
6. In the admin dashboard visit **QR code posters**. The current URL is loaded from the database. Refresh the page; the QR should target `https://...trycloudflare.com/request/barangay-clearance`.
7. On a separate phone using mobile data, first open the full link from beneath the QR, then scan the QR. Both destinations must match.
8. Complete the form (date of birth populates age automatically), review, then **Final submit**. A request should be created only at this last step.
9. Staff dashboard → Document requests → review application → approve after verification → prepare/print → record release.
10. Check Request reports and Admin Activity Log for aggregate counts and actions.
11. End the tunnel with Ctrl+C after testing. Do not share the database, your admin password, `.env`, private tracking code or application keys.

**Troubleshooting:**
- `php requires >= 8.4`: Run Herd PHP directly as shown above.
- `cloudflared not recognized`: Start the tunnel in external PowerShell where `cloudflared --version` works.
- `503`: Public application settings incomplete/disabled or Laravel maintenance mode.
- `502`: Cloudflare tunnel cannot reach local server; start Laravel and check port 8000.
- Form opens but default blue links/Times New Roman: `/css/barangay.css` is not loading through the tunnel; inspect asset URL and hard-refresh.
- QR connects to `127.0.0.1`: Old QR poster; refresh after the new tunnel URL has been saved.
- QR points to expired Quick Tunnel: Start a new tunnel through the script and generate a new QR.
