/**
 * session_monitor.js
 * Include this in all game pages to monitor session status in real-time
 */

class SessionMonitor {
  constructor(checkInterval = 5000) {
    // Check every 5 seconds
    this.checkInterval = checkInterval;
    this.isChecking = false;
    this.failureCount = 0;
    this.maxFailures = 3;
  }

  /**
   * Start monitoring session
   */
  start() {
    console.log("[SessionMonitor] Starting session monitoring...");
    this.checkSession(); // Initial check
    this.intervalId = setInterval(
      () => this.checkSession(),
      this.checkInterval
    );
  }

  /**
   * Stop monitoring
   */
  stop() {
    if (this.intervalId) {
      clearInterval(this.intervalId);
      console.log("[SessionMonitor] Stopped session monitoring");
    }
  }

  /**
   * Check session status via AJAX
   */
  async checkSession() {
    if (this.isChecking) return;

    this.isChecking = true;

    try {
      const response = await fetch("check_session.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        credentials: "same-origin",
      });

      const data = await response.json();

      if (!data.valid) {
        this.handleInvalidSession(data.message);
      } else {
        this.failureCount = 0; // Reset failure count on success
      }
    } catch (error) {
      console.error("[SessionMonitor] Check failed:", error);
      this.failureCount++;

      if (this.failureCount >= this.maxFailures) {
        this.handleInvalidSession("Connection error. Please refresh the page.");
      }
    } finally {
      this.isChecking = false;
    }
  }

  /**
   * Handle invalid session
   */
  handleInvalidSession(message) {
    this.stop();

    // Show alert
    alert(
      message ||
        "Your session is no longer valid. You will be redirected to login."
    );

    // Redirect to login
    window.location.href = "../index.php";
  }
}

// Auto-start monitoring when page loads
document.addEventListener("DOMContentLoaded", function () {
  // Create session monitor instance
  window.sessionMonitor = new SessionMonitor(5000); // Check every 5 seconds
  window.sessionMonitor.start();

  console.log("[SessionMonitor] Initialized and monitoring started");
});

// Stop monitoring when page unloads
window.addEventListener("beforeunload", function () {
  if (window.sessionMonitor) {
    window.sessionMonitor.stop();
  }
});
