class CustomFooter extends HTMLElement {
  connectedCallback() {
    this.attachShadow({ mode: 'open' });
    
    const basePath = '/new/';
    
    this.shadowRoot.innerHTML = `
      <style>
        footer {
          background: #1e1b4b;
          color: white;
          padding: 3rem 2rem;
          margin-top: 4rem;
          width: 100%;
        }
        .footer-content {
          max-width: 1200px;
          margin: 0 auto;
          display: grid;
          grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
          gap: 2rem;
        }
        .footer-section h3 {
          font-size: 1.125rem;
          font-weight: 600;
          margin-bottom: 1rem;
          color: #a5b4fc;
        }
        .footer-section ul {
          list-style: none;
          padding: 0;
          margin: 0;
        }
        .footer-section li {
          margin-bottom: 0.6rem;
        }
        .footer-section a {
          color: #e0e7ff;
          text-decoration: none;
          transition: color 0.2s;
          cursor: pointer;
        }
        .footer-section a:hover {
          color: white;
        }
        .social-icons {
          display: flex;
          gap: 1rem;
          margin-top: 1rem;
        }
        .social-icons a {
          color: white;
          transition: transform 0.2s, color 0.2s;
        }
        .social-icons a:hover {
          transform: translateY(-2px);
          color: #a5b4fc;
        }
        .copyright {
          text-align: center;
          margin-top: 3rem;
          padding-top: 2rem;
          border-top: 1px solid #4f46e5;
          color: #a5b4fc;
          font-size: 0.875rem;
        }

        /* Responsive design for fixed sidebar */
        @media (min-width: 769px) {
          footer {
            margin-left: 16rem;
            width: calc(100% - 16rem);
          }
        }

        @media (max-width: 768px) {
          footer {
            margin-left: 0;
            width: 100%;
          }
        }
      </style>
      
                <!-- Footer -->
                <footer class="mt-12 pt-8 border-t border-gray-200">
                    <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-8 text-white">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                            <div>
                                <div class="flex items-center space-x-2 mb-4">
                                    <i data-feather="globe" class="w-6 h-6 text-[#9CCB86]"></i>
                                    <h3 class="text-xl font-bold">News Hub</h3>
                                </div>
                                <p class="text-white/80 text-sm">Stay informed with the latest news from around the world. Quality journalism, trusted sources.</p>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Quick Links</h4>
                                <ul class="space-y-2 text-sm">
                                    <li><a href="index.php" class="hover:text-[#9CCB86] transition-colors">Home</a></li>
                                    <li><a href="bookmarks.php" class="hover:text-[#9CCB86] transition-colors">My Bookmarks</a></li>
                                    <li><a href="profile.php" class="hover:text-[#9CCB86] transition-colors">My Profile</a></li>
                                    <li><a href="about.php" class="hover:text-[#9CCB86] transition-colors">About Us</a></li>
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Categories</h4>
                                <ul class="space-y-2 text-sm">
                                    <?php foreach(array_slice($categories, 0, 5) as $cat_name => $icon): ?>
                                        <li><a href="index.php?cat=<?= urlencode($cat_name) ?>" class="hover:text-[#9CCB86] transition-colors"><?= htmlspecialchars($cat_name) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <div>
                                <h4 class="font-semibold mb-4">Connect</h4>
                                <div class="flex space-x-4">
                                    <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-colors">
                                        <i data-feather="facebook" class="w-4 h-4"></i>
                                    </a>
                                    <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-colors">
                                        <i data-feather="twitter" class="w-4 h-4"></i>
                                    </a>
                                    <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-white/20 transition-colors">
                                        <i data-feather="instagram" class="w-4 h-4"></i>
                                    </a>
                                </div>
                                <p class="text-sm mt-6 text-white/70">© 2026 News Hub. All rights reserved.</p>
                            </div>
                        </div>
                    </div>
                </footer>

    `;

    // Link handlers add karo
    this.setupLinkHandlers();
    this.loadFeatherIcons();
  }

  setupLinkHandlers() {
    // Internal links handle karo
    this.shadowRoot.querySelectorAll('a[data-href]').forEach(link => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        const href = link.getAttribute('data-href');
        const fullUrl = '/new/' + href;
        window.location.href = fullUrl;
      });
    });

    // External links (social media) already target="_blank" ke saath hain
    this.shadowRoot.querySelectorAll('a.external-link').forEach(link => {
      link.addEventListener('click', (e) => {
        // External links ko normally handle hone do
      });
    });
  }

  loadFeatherIcons() {
    if (typeof feather !== 'undefined') {
      this.renderIcons();
    } else {
      const script = document.createElement("script");
      script.src = "https://unpkg.com/feather-icons";
      script.onload = () => this.renderIcons();
      document.head.appendChild(script);
    }
  }

  renderIcons() {
    this.shadowRoot.querySelectorAll('i[data-feather]').forEach(icon => {
      const iconName = icon.getAttribute('data-feather');
      if (feather.icons[iconName]) {
        icon.outerHTML = feather.icons[iconName].toSvg({ 
          width: 18, 
          height: 18 
        });
      }
    });
  }
}

customElements.define('custom-footer', CustomFooter);