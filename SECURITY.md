Security Policy
---------------

### Supported Versions

Only the latest version is actively supported.

### Reporting a Vulnerability

Please report vulnerabilities by email to devops@rhymix.org.
Please DO NOT use GitHub issues, pull requests, or any other public channel for this purpose.

You may also use GitHub Security Advisories to reach us.
This will be associated with your GitHub account once a fix has been published,
and it may facilitate CVE assignment.

If you are a Korean security researcher, you can report vulnerabilities through KISA's KNVD.
KISA will review the information and pass it along to us without identifying you.

### Note on Superuser Accounts

We do not consider it a vulnerability if the superuser (is_admin=Y) account
can insert scripts or delete information. That's what the superuser account is for!

Normally, whoever owns the superuser account is also assumed to have the privilege
to upload files, including arbitrary PHP scripts, to the web server.

It will, however, be considered a serious vulnerability if someone else can
trick a superuser to perform such actions inadvertently,
for example through a CSRF attack.

### Note on Deliberate Change of Configuration

We do not consider it a vulnerability if the superuser (is_admin=Y) can change the website configuration
in a way that can be reasonably expected to reduce security.

For example, allowing thumbnail generation from external resources may open the door to SSRF,
and selecting a lower version of jQuery may increase exposure to XSS attacks.
The superuser can turn off HttpOnly and SameSite attributes for the session cookie,
and assign arbitrary server-side paths to external pages.

None of the above are considered vulnerabilities.
Such capabilities are made available for specific use cases,
and the superuser takes full responsibility for deciding whether their use case justifies the risk.
The goal of Rhymix is to empower website owners, not babysit them.

It will, however, be considered a vulnerability if someone else can trick the superuser
into changing the website configuration, for example through a CSRF attack.
