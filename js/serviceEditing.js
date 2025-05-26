document.addEventListener("DOMContentLoaded", () => {
  const containers = document.querySelectorAll(".contains_service_image");

  if (containers.length === 0) {
    console.error("No .contains_service_image elements found.");
    return;
  }

  containers.forEach((container) => {
    const btn = container.querySelector(".deleteImage");
    const imageId = container.getAttribute("data-image-id");

    // 1) Toggle button visibility
    container.addEventListener("click", (e) => {
      if (e.target === btn) return;
      btn.classList.toggle("hidden");
    });

    // 2) Handle delete click
    btn.addEventListener("click", (e) => {
      e.stopPropagation();
      if (!confirm("Delete this image?")) return;

      fetch("/controller/serviceDetailsController.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `action=delete&imageId=${encodeURIComponent(imageId)}`,
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.status === "success") {
            container.remove();
          } else {
            console.error("Delete failed:", data);
          }
        })
        .catch((err) => {
          console.error("Fetch error:", err);
        });
    });
  });
});
