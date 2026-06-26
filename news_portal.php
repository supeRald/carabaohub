<?php 
require_once 'config/db_connect.php';

/** * DATA FETCHING LOGIC 
 */

// 1. TOP STORY (Featured)
$stmt = $pdo->query("SELECT n.*, u.full_name as author_name FROM news_articles n LEFT JOIN users u ON n.author_id = u.id WHERE n.is_featured = 1 ORDER BY n.created_at DESC LIMIT 1");
$featured = $stmt->fetch();
$featured_id = $featured ? $featured['id'] : 0;

// 2. MARKET TREND (Latest one, excluding featured)
$trend_stmt = $pdo->prepare("SELECT * FROM news_articles WHERE category = 'Market Trend' AND id != ? ORDER BY created_at DESC LIMIT 1");
$trend_stmt->execute([$featured_id]);
$trend = $trend_stmt->fetch();
$trend_id = $trend ? $trend['id'] : 0;

// 3. TECH UPDATE (Latest one, excluding featured and trend)
$tech_stmt = $pdo->prepare("SELECT * FROM news_articles WHERE category = 'Tech Update' AND id != ? AND id != ? ORDER BY created_at DESC LIMIT 1");
$tech_stmt->execute([$featured_id, $trend_id]);
$tech = $tech_stmt->fetch();
$tech_id = $tech ? $tech['id'] : 0;

// 4. RECENT ARTICLES (The rest, excluding all special cards above)
$exclude_ids = array_filter([$featured_id, $trend_id, $tech_id]);
$placeholders = count($exclude_ids) > 0 ? implode(',', array_fill(0, count($exclude_ids), '?')) : '0';

$recent_stmt = $pdo->prepare("SELECT n.*, u.full_name FROM news_articles n LEFT JOIN users u ON n.author_id = u.id WHERE n.id NOT IN ($placeholders) ORDER BY n.created_at DESC LIMIT 2");
$recent_stmt->execute(array_values($exclude_ids));
$recent_articles = $recent_stmt->fetchAll();

// 5. AGRI TESTIMONIALS from settings table
$quote_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'agri_quote' LIMIT 1");
$quote_text = $quote_stmt->fetchColumn() ?: "Agriculture is our wisest pursuit, because it will in the end contribute most to real wealth, good morals, and happiness.";

$author_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'quote_author' LIMIT 1");
$quote_author = $author_stmt->fetchColumn() ?: "Thomas Jefferson";

$origin_stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'quote_origin' LIMIT 1");
$quote_origin = $origin_stmt->fetchColumn() ?: "Marinduque Farmer";

include('includes/header.php'); 
?>

<div class="container mt-4">
    <div class="d-flex align-items-center justify-content-between bg-white p-3 rounded-pill shadow-sm border px-4">
        <div>
            <a href="index.php" class="btn btn-sm btn-light rounded-pill px-3 fw-bold text-success border">
                <i class="fa-solid fa-arrow-left me-2"></i> Back to Home
            </a>
        </div>
        <div class="text-end small d-none d-md-block">
            <span class="text-muted">Currently Viewing:</span> 
            <span class="fw-bold ms-1 text-dark">Agri-News Portal</span>
            <span class="mx-2 text-muted">|</span>
            <span class="text-muted"><i class="fa-solid fa-calendar-day me-1 text-success"></i> <?php echo date('M d, Y'); ?></span>
        </div>
    </div>
</div>

<div class="py-5">
    <div class="container text-center">
        <h1 class="fw-bold display-4 mb-2">Marinduque <span class="text-success border-bottom border-4 border-success">Agri-Insights</span></h1>
        <p class="text-muted lead mb-4">The latest updates, success stories, and farming innovations from the heart of the Philippines.</p>
        
        <div class="row justify-content-center">
            <div class="col-md-6">
                <form action="news_search.php" method="GET" class="input-group rounded-pill border shadow-sm overflow-hidden p-1 bg-white">
                    <span class="input-group-text border-0 bg-white ps-3"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" name="q" class="form-control border-0 px-2" placeholder="Search articles or success stories...">
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Search</button>
                </form>
                <div class="mt-3 small">
                    <span class="text-muted me-2">Trending:</span>
                    <a href="#" class="badge rounded-pill bg-light text-dark text-decoration-none border me-1">#pagrioinaction</a>
                    <a href="#" class="badge rounded-pill bg-light text-dark text-decoration-none border me-1">#magsasakangmarinduqueño</a>
                    <a href="#" class="badge rounded-pill bg-light text-dark text-decoration-none border">#mangingisdangmarinduqueño</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">
        
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-5 overflow-hidden h-100 bento-card main-feature">
                <div class="position-relative h-100">
                    <img src="<?php echo !empty($featured['image_featured']) ? $featured['image_featured'] : 'assets/img/default-news.jpg'; ?>" class="w-100 h-100 object-fit-cover" style="min-height: 450px;">
                    <div class="position-absolute bottom-0 start-0 w-100 p-4 p-md-5 text-white bg-gradient-dark">
                        <span class="badge bg-success mb-3 px-3 py-2 rounded-pill shadow-sm">Top Story</span>
                        <h2 class="fw-bold display-6"><?php echo htmlspecialchars($featured['title'] ?? 'Stay Tuned for News'); ?></h2>
                        <p class="opacity-75 d-none d-md-block text-truncate-2">
                            <?php echo substr(strip_tags($featured['content'] ?? 'No featured article available at the moment.'), 0, 160); ?>...
                        </p>
                        <?php if($featured): ?>
                        <a href="article_view.php?id=<?php echo $featured['id']; ?>" class="btn btn-light rounded-pill px-4 fw-bold mt-2 shadow-sm">Read Full Story</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="row g-4 h-100">
                <div class="col-12">
					<div class="card border-0 shadow-sm rounded-5 overflow-hidden h-100 bento-card border-start border-5 border-warning bg-warning bg-opacity-10">
						<div class="row g-0 h-100">
							<div class="col-4">
								<img src="<?php echo !empty($trend['image_featured']) ? $trend['image_featured'] : 'assets/img/default-trend.jpg'; ?>" 
									 class="h-100 w-100 object-fit-cover" 
									 style="min-height: 120px;">
							</div>
							
							<div class="col-8 p-4 d-flex flex-column justify-content-center">
								<h6 class="text-warning fw-bold small uppercase ls-1 mb-1">
									<i class="fa-solid fa-chart-line me-1"></i> Market Trend
								</h6>
								<h5 class="fw-bold text-dark mb-1">
									<?php echo htmlspecialchars($trend['title'] ?? 'Market Updates Coming Soon'); ?>
								</h5>
								<p class="text-muted small mb-0 text-truncate-2">
									<?php echo substr(strip_tags($trend['content'] ?? 'Gathering latest price trends in Marinduque.'), 0, 85); ?>...
								</p>
								
								<?php if($trend): ?>
									<a href="article_view.php?id=<?php echo $trend['id']; ?>" class="text-warning x-small fw-bold text-decoration-none mt-2">
										View Details <i class="fa-solid fa-arrow-right ms-1"></i>
									</a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
                
                <div class="col-12">
				<div class="card border-0 shadow-sm rounded-5 overflow-hidden bento-card h-100 border-start border-5 border-info bg-info bg-opacity-10">
					<div class="row g-0 h-100">
						<div class="col-4">
							<img src="<?php echo !empty($tech['image_featured']) ? $tech['image_featured'] : 'assets/img/default-tech.jpg'; ?>" 
								 class="h-100 w-100 object-fit-cover" 
								 style="min-height: 120px;">
						</div>
						
						<div class="col-8 p-3 d-flex flex-column justify-content-center">
							<span class="badge bg-info-subtle text-info rounded-pill small mb-2 align-self-start">
								<i class="fa-solid fa-microchip me-1"></i> Tech Update
							</span>
							
							<h6 class="fw-bold text-dark mb-1">
								<?php echo htmlspecialchars($tech['title'] ?? 'Innovation in Farming'); ?>
							</h6>
							
							<p class="text-muted x-small mb-0 text-truncate-2">
								<?php echo substr(strip_tags($tech['content'] ?? 'Updating systems for Marinduque agriculture...'), 0, 85); ?>...
							</p>

							<?php if($tech): ?>
								<a href="article_view.php?id=<?php echo $tech['id']; ?>" class="text-info x-small fw-bold text-decoration-none mt-2">
									View details <i class="fa-solid fa-chevron-right ms-1"></i>
								</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
            </div>
        </div>

        <div class="col-md-4">
			<div class="card border-0 shadow rounded-5 p-4 h-100 bento-card bg-success text-white">
				<i class="fa-solid fa-quote-left display-4 opacity-25"></i>
				
				<h4 class="fw-bold mt-2 italic">
					"<?php echo htmlspecialchars($quote_text); ?>"
				</h4>
				
				<div class="d-flex align-items-center mt-4">
					<div class="bg-white rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px;">
						 <i class="fa-solid fa-user text-success"></i>
					</div>
					<div>
						<p class="small fw-bold mb-0"><?php echo htmlspecialchars($quote_author); ?></p>
						<p class="x-small opacity-75 mb-0"><?php echo htmlspecialchars($quote_origin); ?></p>
					</div>
				</div>
			</div>
		</div>

        <?php foreach($recent_articles as $article): ?>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-5 overflow-hidden h-100 bento-card border text-dark text-decoration-none">
                <img src="<?php echo !empty($article['image_featured']) ? $article['image_featured'] : 'assets/img/default-news.jpg'; ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                <div class="card-body p-4">
                    <span class="text-muted x-small"><i class="fa-regular fa-clock me-1"></i> <?php echo date('M d, Y', strtotime($article['created_at'])); ?></span>
                    <h5 class="fw-bold mt-2"><?php echo htmlspecialchars($article['title']); ?></h5>
                    <p class="text-muted small mb-3"><?php echo substr(strip_tags($article['content']), 0, 90); ?>...</p>
                    <a href="article_view.php?id=<?php echo $article['id']; ?>" class="text-success text-decoration-none fw-bold small">Read More <i class="fa-solid fa-chevron-right ms-1"></i></a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="col-md-4">
				<div class="card border-0 shadow-sm rounded-5 p-4 bg-light h-100 bento-card text-center d-flex flex-column justify-content-center align-items-center border">
					<div class="icon-circle bg-success text-white shadow-sm mb-3">
						<i class="fa-solid fa-paper-plane fa-2x"></i>
					</div>
					
					<h5 class="fw-bold text-dark">Stay Connected</h5>
					<p class="text-muted small mb-4">Follow our official channels for real-time Marinduque agri-updates.</p>
					
					<div class="w-100 px-2">
						<a href="https://www.facebook.com/PagriDuque" target="_blank" class="btn btn-outline-primary rounded-pill w-100 py-2 fw-bold shadow-sm mb-2 border-2">
							<i class="fa-brands fa-facebook me-2"></i> PagriDuque
						</a>
						
						<a href="mailto:agriduque@yahoo.com" class="btn btn-success rounded-pill w-100 py-2 fw-bold shadow-sm">
							<i class="fa-solid fa-envelope me-2"></i> agriduque@yahoo.com
						</a>
						
						<div class="mt-3">
							<span class="x-small text-muted italic">Maging updated sa buhay-bukid!</span>
						</div>
					</div>
				</div>
			</div>
    </div>
</div>

<style>
    .bento-card { transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1); cursor: pointer; }
    .bento-card:hover { transform: translateY(-8px); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15) !important; }
    .bg-gradient-dark { background: linear-gradient(to top, rgba(0,0,0,0.9), transparent); }
    .icon-circle { width: 70px; height: 70px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
    .ls-1 { letter-spacing: 1px; }
    .x-small { font-size: 0.75rem; }
    .text-truncate-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>

<?php include('includes/footer.php'); ?>