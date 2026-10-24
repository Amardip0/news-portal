class CustomNavbar extends HTMLElement {
  connectedCallback() {
    this.attachShadow({ mode: "open" });
    this.shadowRoot.innerHTML = `
      <style>
        nav {
          background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
          padding: 1rem 2rem;
          display: flex;
          justify-content: space-between;
          align-items: center;
          flex-wrap: wrap;
          box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .logo-container {
          display: flex;
          align-items: center;
          gap: 0.5rem;
          text-decoration: none;
          color: white;
          transition: opacity 0.2s;
        }
        .logo-container:hover {
          opacity: 0.9;
        }
        .logo {
          color: white;
          font-weight: bold;
          font-size: 1.5rem;
          display: flex;
          align-items: center;
          gap: 0.5rem;
        }
        .nav-links {
          display: flex;
          gap: 1.5rem;
          list-style: none;
          margin: 0;
          padding: 0;
        }
        a {
          color: white;
          text-decoration: none;
          transition: opacity 0.2s;
          font-weight: 500;
        }
        a:hover {
          opacity: 0.9;
        }
        .search-container {
          position: relative;
        }
        .search-container input {
          padding: 0.5rem 2.5rem 0.5rem 1rem;
          border-radius: 0.375rem;
          border: none;
          outline: none;
          font-size: 0.95rem;
        }
        .search-container i {
          position: absolute;
          right: 0.75rem;
          top: 50%;
          transform: translateY(-50%);
          color: gray;
        }
        .mobile-menu-btn {
          display: none;
          background: none;
          border: none;
          color: white;
          cursor: pointer;
        }
        @media (max-width: 768px) {
          .nav-links, .search-container {
            display: none;
          }
          .mobile-menu-btn {
            display: block;
          }
        }
      </style>

      <nav>
        <a href="index.php" class="logo-container">
          <div class="logo">
            <i class="icon-home"></i>
            <span>News Hub</span>
          </div>
        </a>

        <ul class="nav-links">
          <li><a href="index.php">Home</a></li>
          <li><a href="Trending.php">Trending</a></li>
          <li><a href="Bookmarks.php">Bookmarks</a></li>
          <li><a href="profile.php">My profile</a></li>
        </ul>
<!--
        <div class="search-container">
          <input type="text" id="search-input" placeholder="Search news...">
          <i class="icon-search"></i>
        </div>-->

        <button class="mobile-menu-btn" id="mobile-menu-btn">
          <i class="icon-menu"></i>
        </button>
      </nav>
    `;

    // Feather icon rendering inside shadow DOM
    const script = document.createElement("script");
    script.src = "https://unpkg.com/feather-icons";
    script.onload = () => {
      this.shadowRoot.querySelectorAll(".icon-home, .icon-search, .icon-menu")
        .forEach((el) => {
          const icon = el.className.replace("icon-", "");
          el.outerHTML = feather.icons[icon].toSvg({ color: "white", width: 20 });
        });
    };
    document.head.appendChild(script);
/*
    // Live search dispatch with proper event propagation
    const searchInput = this.shadowRoot.getElementById("search-input");
    searchInput.addEventListener("input", (e) => {
      const query = e.target.value.toLowerCase();
      this.dispatchEvent(new CustomEvent("live-search", {
        detail: query,
        bubbles: true,
        composed: true
      }));
    });*/
  }
}

customElements.define("custom-navbar", CustomNavbar);