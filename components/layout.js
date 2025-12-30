/**
 * Layout JavaScript - Handles sidebar toggle and responsive behavior
 * Include this script in every page that uses navbar + sidebar
 * Usage: <script src="../components/layout.js"></script>
 */

document.addEventListener("DOMContentLoaded", () => {
  const sidebarToggle = document.getElementById("sidebarToggle")
  const sidebar = document.getElementById("sidebar")
  const mainContent = document.getElementById("mainContent")

  // Toggle sidebar on button click
  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", () => {
      sidebar.classList.toggle("show")
    })
  }

  // Close sidebar when a menu link is clicked on mobile
  if (sidebar) {
    const sidebarLinks = sidebar.querySelectorAll("a")
    sidebarLinks.forEach((link) => {
      link.addEventListener("click", () => {
        if (window.innerWidth <= 768) {
          sidebar.classList.remove("show")
        }
      })
    })
  }

  // Handle window resize for responsive behavior
  window.addEventListener("resize", () => {
    if (window.innerWidth > 768) {
      if (sidebar) sidebar.classList.remove("show")
    }
  })
})
