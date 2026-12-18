<?php
require_once __DIR__ . '/config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
  header("Location: user/login.php");
  exit;
}

// Get user info
$user_id = $_SESSION['user_id'];
$user_query = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$user = $user_result->fetch_assoc();

// Fetch trending news (pre-aggregated derived joins avoid SELECT * and multi-table row multiplication)
$query = "
    SELECT n.id,
           n.title,
           LEFT(COALESCE(n.content, ''), 320) AS content,
           n.category,
           n.created_at,
           n.image,
           COALESCE(b.cnt, 0) AS bookmark_count,
           COALESCE(v.cnt, 0) AS view_count,
           COALESCE(c.cnt, 0) AS comment_count,
           (COALESCE(b.cnt, 0) * 3 + COALESCE(v.cnt, 0) * 2 + COALESCE(c.cnt, 0) * 1.5) AS trending_score
    FROM news n
    LEFT JOIN (SELECT news_id, COUNT(*) AS cnt FROM bookmarks GROUP BY news_id) b ON b.news_id = n.id
    LEFT JOIN (SELECT news_id, COUNT(*) AS cnt FROM views GROUP BY news_id) v ON v.news_id = n.id
    LEFT JOIN (SELECT news_id, COUNT(*) AS cnt FROM comments GROUP BY news_id) c ON c.news_id = n.id
    WHERE n.status = 'published'
    ORDER BY trending_score DESC, n.created_at DESC
    LIMIT 20
";
$res = $conn->query($query);

// Get trending categories
$category_query = "
    SELECT n.category, COUNT(*) as count
    FROM news n
    WHERE n.status = 'published'
    GROUP BY n.category
    ORDER BY count DESC
    LIMIT 6
";
$category_result = $conn->query($category_query);

// Get trending stats via independent aggregates (avoids 3-way JOIN fanout)
$stats_query = "
    SELECT
        (SELECT COUNT(*) FROM news WHERE status = 'published') AS total_news,
        (SELECT COUNT(*) FROM bookmarks b INNER JOIN news n ON n.id = b.news_id WHERE n.status = 'published') AS total_bookmarks,
        (SELECT COUNT(*) FROM views v INNER JOIN news n ON n.id = v.news_id WHERE n.status = 'published') AS total_views,
        (SELECT COUNT(*) FROM comments c INNER JOIN news n ON n.id = c.news_id WHERE n.status = 'published') AS total_comments
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Categories array
$categories = [
  "World" => "globe",
  "Business" => "dollar-sign",
  "Technology" => "cpu",
  "Health" => "heart",
  "Entertainment" => "film",
  "Sports" => "award",
  "Environment" => "cloud",
  "Science" => "activity",
  "Politics" => "shield"
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trending News - News Hub</title>
  <?= nh_render_seo_meta([
      'title'       => 'Trending News — NewsHub India',
      'description' => 'Discover trending Indian and global news stories ranked by reader engagement, bookmarks, views, and comments.',
      'url'         => nh_seo_url('trending.php'),
  ]) ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    :root {
      --dark-green: #134E5E;
      --light-green: #71B280;
      --light-bg: #F0F7F1;
      --white: #ffffff;
      --text-dark: #134E5E;
      --text-light: #5D737E;
      --gradient-bg: linear-gradient(135deg, #134E5E 0%, #71B280 100%);
      --gradient-light: linear-gradient(135deg, #71B280 0%, #9CCB86 100%);
      --trending-orange: #2E8B57;
      --trending-red: #134E5E;
      --trending-yellow: #9CCB86;
    }

    body {
      background-color: var(--light-bg);
      color: var(--text-dark);
      font-family: 'Segoe UI', sans-serif;
    }

    .gradient-text {
      background: var(--gradient-bg);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .gradient-bg {
      background: var(--gradient-bg);
    }

    .trending-gradient {
      background: linear-gradient(135deg, #134E5E 0%, #2E8B57 100%);
    }

    .card-shadow {
      box-shadow: 0 10px 40px rgba(19, 78, 94, 0.1);
    }

    .hover-lift {
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .hover-lift:hover {
      transform: translateY(-5px);
      box-shadow: 0 20px 60px rgba(19, 78, 94, 0.15);
    }

    /* Pulse animation for trending badge */
    @keyframes pulse {

      0%,
      100% {
        transform: scale(1);
      }

      50% {
        transform: scale(1.1);
      }
    }

    .trending-pulse {
      animation: pulse 2s infinite;
    }

    /* Fire animation */
    @keyframes fire {

      0%,
      100% {
        opacity: 0.8;
      }

      50% {
        opacity: 1;
      }
    }

    .fire-animation {
      animation: fire 1s infinite;
      color: #9CCB86;
    }

    /* Trending rank colors */
    .trending-1 {
      background: linear-gradient(135deg, #134E5E, #2E8B57);
    }

    .trending-2 {
      background: linear-gradient(135deg, #1b6575, #71B280);
    }

    .trending-3 {
      background: linear-gradient(135deg, #d97706, #f59e0b);
    }

    .trending-4-10 {
      background: linear-gradient(135deg, #71B280, #9CCB86);
    }

    /* Heat map colors */
    .heat-high {
      background-color: rgba(19, 78, 94, 0.08);
      border-left: 4px solid #134E5E;
    }

    .heat-medium {
      background-color: rgba(46, 139, 87, 0.08);
      border-left: 4px solid #2E8B57;
    }

    .heat-low {
      background-color: rgba(113, 178, 128, 0.08);
      border-left: 4px solid #71B280;
    }

    /* Custom scrollbar */
    ::-webkit-scrollbar {
      width: 8px;
      height: 8px;
    }

    ::-webkit-scrollbar-track {
      background: var(--light-bg);
      border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
      background: var(--light-green);
      border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb:hover {
      background: var(--dark-green);

    }


    /* Footer width control */
    footer {
      max-width: 1500px !important;
      /* Adjust width as needed */
      margin: 40px auto 0 auto !important;
      border-radius: 20px !important;
    }

    /* Or if footer has a specific class */
    .footer-class {
      max-width: 800px;
      margin-left: auto;
      margin-right: auto;
      width: 100%;
    }
  </style>
</head>

<body class="bg-gray-50">
  <?php include __DIR__ . '/includes/header.php'; ?>

  <!-- Main Content -->
  <main class="container mx-auto px-4 py-8">
    <!-- Hero Section -->
    <div class="mb-12">
      <div class="bg-gradient-to-r from-[#07222b] via-[#134E5E] to-[#2E8B57] rounded-2xl p-8 text-white shadow-xl mb-8">
        <div class="flex flex-col md:flex-row items-center justify-between">
          <div class="md:w-2/3">
            <h1 class="text-4xl md:text-5xl font-bold mb-4 flex items-center gap-3">
              <i class="fas fa-fire fire-animation text-5xl"></i>
              Trending Now
            </h1>
            <p class="text-lg md:text-xl opacity-90 mb-6">
              Discover what's hot and happening right now! These are the most popular stories based on engagement, shares, and views.
            </p>
            <div class="flex flex-wrap gap-4">
              <div class="bg-white/20 backdrop-blur-sm px-4 py-2 rounded-lg">
                <div class="text-2xl font-bold"><?= $stats['total_news'] ?? 0 ?></div>
                <div class="text-sm">Total Stories</div>
              </div>
              <div class="bg-white/20 backdrop-blur-sm px-4 py-2 rounded-lg">
                <div class="text-2xl font-bold"><?= $stats['total_bookmarks'] ?? 0 ?></div>
                <div class="text-sm">Total Bookmarks</div>
              </div>
              <div class="bg-white/20 backdrop-blur-sm px-4 py-2 rounded-lg">
                <div class="text-2xl font-bold"><?= $stats['total_views'] ?? 0 ?></div>
                <div class="text-sm">Total Views</div>
              </div>
            </div>
          </div>
          <div class="mt-6 md:mt-0">
            <div class="w-48 h-48 relative">
              <div class="absolute inset-0 bg-white/10 rounded-full"></div>
              <div class="absolute inset-4 bg-white/20 rounded-full flex items-center justify-center">
                <i class="fas fa-chart-line text-6xl text-white"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Trending Categories -->
    <div class="mb-12">
      <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
        <i class="fas fa-hashtag text-[#2E8B57]"></i>
        Hot Categories
      </h2>
      <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <?php
        $color_classes = [
          'bg-red-100 text-red-800',
          'bg-orange-100 text-orange-800',
          'bg-yellow-100 text-yellow-800',
          'bg-green-100 text-green-800',
          'bg-blue-100 text-blue-800',
          'bg-[#e8f5e9] text-[#134E5E]'
        ];
        $i = 0;
        while ($category = $category_result->fetch_assoc()):
          $color_class = $color_classes[$i % count($color_classes)];
          $i++;
        ?>
          <div class="<?= $color_class ?> p-4 rounded-xl text-center hover-lift cursor-pointer">
            <div class="text-2xl font-bold mb-2"><?= $category['count'] ?></div>
            <div class="font-semibold"><?= htmlspecialchars($category['category']) ?></div>
          </div>
        <?php endwhile; ?>
      </div>
    </div>

    <!-- Trending News Grid -->
    <div class="mb-12">
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
          <i class="fas fa-bolt text-[#FFD166]"></i>
          Top Trending Stories
          <span class="text-sm font-normal text-gray-600">(Based on engagement score)</span>
        </h2>
        <div class="flex items-center gap-2 text-gray-600">
          <i class="fas fa-info-circle"></i>
          <span class="text-sm">Updated just now</span>
        </div>
      </div>

      <div id="trendingGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php
        $counter = 0;
        while ($news = $res->fetch_assoc()):
          $counter++;
          $trending_class = '';
          $heat_class = '';
          $ranking = $counter;

          // Determine trending class based on rank
          if ($ranking == 1) $trending_class = 'trending-1';
          elseif ($ranking == 2) $trending_class = 'trending-2';
          elseif ($ranking == 3) $trending_class = 'trending-3';
          else $trending_class = 'trending-4-10';

          // Determine heat class based on trending score
          $score = $news['trending_score'] ?? 0;
          if ($score > 50) $heat_class = 'heat-high';
          elseif ($score > 20) $heat_class = 'heat-medium';
          else $heat_class = 'heat-low';

          // Process image path (animated SVG editorial fallback when missing)
          $image_path = resolve_media_url($news['image'] ?? '', 'assets/images/news-fallback.svg');
          $fallback_svg = app_url('assets/images/news-fallback.svg');
        ?>
          <div class="relative bg-white rounded-2xl overflow-hidden card-shadow hover-lift <?= $heat_class ?>">
            <!-- Ranking Badge -->
            <div class="absolute top-4 left-4 z-10">
              <div class="<?= $trending_class ?> text-white w-10 h-10 rounded-full flex items-center justify-center font-bold text-lg shadow-lg">
                #<?= $ranking ?>
              </div>
            </div>

            <!-- News Image -->
            <div class="relative h-48 overflow-hidden bg-[#0a2f3a]">
              <img src="<?= htmlspecialchars($image_path) ?>"
                alt="<?= htmlspecialchars($news['title']) ?>"
                class="w-full h-full object-cover transition-transform duration-500 hover:scale-110"
                onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallback_svg) ?>';">
              <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent pointer-events-none"></div>
            </div>

            <!-- News Content -->
            <div class="p-6">
              <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-gray-100 text-gray-800">
                  <?= htmlspecialchars(strtoupper($news['category'])) ?>
                </span>
                <span class="text-xs text-gray-500 flex items-center gap-1">
                  <i class="fas fa-clock"></i>
                  <?= date('M d, Y', strtotime($news['created_at'])) ?>
                </span>
              </div>

              <h3 class="text-lg font-bold text-gray-800 mb-3 line-clamp-2"><?= htmlspecialchars($news['title']) ?></h3>
              <p class="text-gray-600 mb-4 text-sm line-clamp-3">
                <?= htmlspecialchars(substr(strip_tags($news['content']), 0, 120)) ?>...
              </p>

              <!-- Engagement Stats -->
              <div class="flex items-center justify-between mb-4 text-sm text-gray-500">
                <div class="flex items-center gap-4">
                  <span class="flex items-center gap-1">
                    <i class="fas fa-bookmark text-[#71B280]"></i>
                    <?= $news['bookmark_count'] ?? 0 ?>
                  </span>
                  <span class="flex items-center gap-1">
                    <i class="fas fa-eye text-[#134E5E]"></i>
                    <?= $news['view_count'] ?? 0 ?>
                  </span>
                  <span class="flex items-center gap-1">
                    <i class="fas fa-comment text-[#2E8B57]"></i>
                    <?= $news['comment_count'] ?? 0 ?>
                  </span>
                </div>
                <div class="text-xs font-semibold px-2 py-1 rounded bg-gray-100">
                  Score: <?= round($news['trending_score'] ?? 0) ?>
                </div>
              </div>

              <!-- Action Button -->
              <a href="article.php?id=<?= $news['id'] ?>"
                class="block w-full bg-gradient-to-r from-[#134E5E] to-[#71B280] text-white text-center py-3 rounded-lg font-semibold hover:shadow-lg transition-all duration-300">
                <i class="fas fa-external-link-alt mr-2"></i> Read Full Story
              </a>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    </div>

    <!-- Trending Analysis -->
    <div class="mb-12">
      <div class="bg-white rounded-2xl p-8 card-shadow">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
          <i class="fas fa-chart-bar text-[#134E5E]"></i>
          Trending Analysis
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div class="bg-[#F0F7F1] p-6 rounded-xl">
            <div class="flex items-center justify-between mb-4">
              <h3 class="font-bold text-lg text-[#134E5E]">Engagement Factors</h3>
              <i class="fas fa-chart-pie text-2xl text-[#71B280]"></i>
            </div>
            <ul class="space-y-3">
              <li class="flex items-center justify-between">
                <span class="flex items-center gap-2">
                  <div class="w-3 h-3 rounded-full bg-[#71B280]"></div>
                  Bookmarks
                </span>
                <span class="font-semibold">Ã—3</span>
              </li>
              <li class="flex items-center justify-between">
                <span class="flex items-center gap-2">
                  <div class="w-3 h-3 rounded-full bg-[#134E5E]"></div>
                  Views
                </span>
                <span class="font-semibold">Ã—2</span>
              </li>
              <li class="flex items-center justify-between">
                <span class="flex items-center gap-2">
                  <div class="w-3 h-3 rounded-full bg-[#2E8B57]"></div>
                  Comments
                </span>
                <span class="font-semibold">Ã—1.5</span>
              </li>
            </ul>
          </div>

          <div class="bg-[#F0F7F1] border border-[#cce3d0] p-6 rounded-xl">
            <div class="flex items-center justify-between mb-4">
              <h3 class="font-bold text-lg text-[#134E5E]">Trending Pattern</h3>
              <i class="fas fa-wave-square text-2xl text-[#2E8B57]"></i>
            </div>
            <p class="text-gray-600 mb-4">
              Stories with highest engagement in last 24 hours appear here. Trend changes every hour.
            </p>
            <div class="text-sm text-gray-500">
              <i class="fas fa-sync-alt mr-2"></i> Updates hourly
            </div>
          </div>

          <div class="bg-[#F0F7F1] border border-[#cce3d0] p-6 rounded-xl">
            <div class="flex items-center justify-between mb-4">
              <h3 class="font-bold text-lg text-[#134E5E]">Top Categories</h3>
              <i class="fas fa-tags text-2xl text-[#71B280]"></i>
            </div>
            <div class="space-y-2">
              <?php
              $category_result->data_seek(0);
              $cat_count = 0;
              while ($category = $category_result->fetch_assoc()):
                if ($cat_count >= 3) break;
                $cat_count++;
              ?>
                <div class="flex justify-between items-center">
                  <span><?= htmlspecialchars($category['category']) ?></span>
                  <span class="font-semibold"><?= $category['count'] ?> stories</span>
                </div>
              <?php endwhile; ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Call to Action -->
    <div class="bg-gradient-to-r from-[#134E5E] to-[#71B280] rounded-2xl p-8 text-white text-center">
      <h2 class="text-3xl font-bold mb-4">Want to Be Trending?</h2>
      <p class="text-lg mb-6 opacity-90 max-w-2xl mx-auto">
        Share, comment, and bookmark your favorite stories to help them climb the trending charts!
      </p>
      <div class="flex flex-col md:flex-row gap-4 justify-center">
        <a href="index.php" class="bg-white text-[#134E5E] px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
          <i class="fas fa-compass mr-2"></i> Explore More News
        </a>
        <a href="user/bookmarks.php" class="bg-transparent border-2 border-white px-6 py-3 rounded-lg font-semibold hover:bg-white/10 transition">
          <i class="fas fa-bookmark mr-2"></i> View Your Bookmarks
        </a>
      </div>
    </div>
  </main>

  <!-- Include shared footer -->
  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="https://unpkg.com/feather-icons"></script>
  <script>if (typeof feather !== 'undefined') { feather.replace(); }</script>

  <script>
    // Add hover effects to cards
    document.addEventListener('DOMContentLoaded', function() {
      const cards = document.querySelectorAll('.hover-lift');
      cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
          const img = this.querySelector('img');
          if (img) {
            img.style.transform = 'scale(1.1)';
          }
        });

        card.addEventListener('mouseleave', function() {
          const img = this.querySelector('img');
          if (img) {
            img.style.transform = 'scale(1)';
          }
        });
      });

      // Add animation to trending badges
      const badges = document.querySelectorAll('.trending-1, .trending-2, .trending-3');
      badges.forEach(badge => {
        badge.classList.add('trending-pulse');
      });

      // Auto-refresh page every 5 minutes
      setTimeout(() => {
        window.location.reload();
      }, 300000); // 5 minutes
    });
  </script>
</body>

</html>