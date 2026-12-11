export function createDemoRequestAdapter(offerId) {
  const storageKey = "haras:demande-recue:v1:" + offerId;
  let lastReceipt = null;

  function check(idempotencyKey) {
    if (lastReceipt?.idempotencyKey === idempotencyKey) return lastReceipt;
    try {
      const saved = JSON.parse(sessionStorage.getItem(storageKey));
      return saved?.idempotencyKey === idempotencyKey && saved.status === "PENDING_REVIEW"
        && saved.requestId === idempotencyKey ? saved : null;
    } catch {
      return null;
    }
  }

  return {
    submit(request) {
      const existing = check(request.idempotencyKey);
      if (existing) return existing;
      lastReceipt = {
        requestId: request.idempotencyKey,
        idempotencyKey: request.idempotencyKey,
        status: "PENDING_REVIEW",
      };
      try {
        sessionStorage.setItem(storageKey, JSON.stringify(lastReceipt));
      } catch {
        // The current page can still check its receipt.
      }
      return lastReceipt;
    },
    check,
  };
}
