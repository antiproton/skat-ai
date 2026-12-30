# Checking IONOS

[Deutsch](IONOS_TEST.md) · **English**

1. Follow the [FileZilla list](../README.en.md#update-with-filezilla). Under `skat-ai-test` use HTTPS, directory authentication, `REMOTE_USER` or `REDIRECT_REMOTE_USER` and an empty `data/enable-tests` file.
2. After login check access with `data/probe.txt`. On HTTP 200 stop using the site and correct the Apache rules.
3. Run the read test and isolated Elo test on the [system page](https://netreal.de/skat-ai-test/ionos/). Check training and all four game modes. Remove `data/enable-tests` to disable diagnostics and training.
4. Check version 0.9.9.86 and all four modes on the [public site](https://netreal.de/skat-ai/). Keep test pages and switch files off that site.
5. Use two and three separate browser profiles. Check offers, joining, private hands, immediate human lead and clearing after at most five seconds, compact interim and final scores, reload and automatic restart after four seconds of interim scores.
6. On separate devices check game sounds, text and read-aloud. Decline a call, then accept one. With two and three players check two-way audio and video, mute and hang-up.
