# Transport

How REST and `admin-ajax` requests are authorized and answered. Part of the map in `docs/ARCHITECTURE.md`.

REST access is enforced only by the middleware attached to a route; a route without middleware is public, so every protected route must attach one (`AdminMiddleware` for administrative routes). Group prefixes and middleware compose through every nesting level. Handlers are built inside the error boundary and every `Throwable` becomes the safe response envelope without a stack trace. The two intentionally public handlers, loop pagination and form submission, apply their own application policies. Loop pagination checks no nonce, because a cached page keeps paginating however old it is, and the signed context authorizes it (see `loop-builder.md`). Form submission takes no public nonce either and uses one only to prove a logged-in visitor's identity (see `form-builder.md`).
