<?php 
require_once 'config/db_connect.php';

// Kunin ang ID sa URL
$id = $_GET['id'] ?? 0;

// Query para makuha ang article details pati ang pangalan ng Author (kung may author_id ka)
$stmt = $pdo->prepare("SELECT n.*, u.full_name as author_name 
                       FROM news_articles n 
                       LEFT JOIN users u ON n.author_id = u.id 
                       WHERE n.id = ?");
$stmt->execute([$id]);
$article = $stmt->fetch();

// Check kung existing ang article
if(!$article) {
    header("Location: news_portal.php"); // I-redirect na lang natin para malinis
    exit;
}
?>
<?php include('includes/header.php'); ?>

<div class="progress rounded-0 sticky-top" style="height: 4px; top: 0; z-index: 1050; background: transparent;">
    <div id="readingProgress" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div>
</div>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="mb-4">
                <a href="news_portal.php" class="text-success text-decoration-none small fw-bold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to News Portal
                </a>
            </div>

            <header class="mb-5">
                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-3">
                    <?php echo htmlspecialchars($article['category']); ?>
                </span>
                
                <h1 class="fw-bold display-5"><?php echo htmlspecialchars($article['title']); ?></h1>
                
                <div class="d-flex align-items-center mt-4 p-3 bg-light rounded-4">
                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                        <i class="fa-solid fa-user-pen"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($article['author_name'] ?? 'PAO Media Team'); ?></h6>
                        <small class="text-muted">
                            Published <?php echo date('F d, Y', strtotime($article['created_at'])); ?> • 
                            <?php 
                                // Simple Reading Time Calculation (approx 200 words per minute)
                                $wordCount = str_word_count(strip_tags($article['content']));
                                $readTime = ceil($wordCount / 200);
                                echo ($readTime < 1 ? '1' : $readTime) . " min read";
                            ?>
                        </small>
                    </div>
                    <div class="ms-auto">
                        <button onclick="window.print()" class="btn btn-white btn-sm rounded-circle shadow-sm border"><i class="fa-solid fa-print"></i></button>
                    </div>
                </div>
            </header>

            <div class="rounded-5 overflow-hidden mb-5 shadow-lg">
                <img src="<?php echo !empty($article['image_featured']) ? $article['image_featured'] : 'images/default-news.jpg'; ?>" 
                     class="w-100 img-fluid" alt="Article Image" 
                     style="max-height: 500px; object-fit: cover;">
            </div>

            <article class="article-body lh-lg fs-5 text-dark">
                <?php 
                    // Ginagamit ang nl2br para mapanatili ang line breaks kung hindi naka-HTML formatting ang content
                    echo $article['content']; 
                ?>
            </article>

            <hr class="my-5">
		<div id="feedback-container" class="bg-light p-4 rounded-5 border shadow-sm mt-5">
			<div class="d-flex justify-content-between align-items-center">
				<div id="feedback-content">
					<h6 class="fw-bold mb-2">Nakatulong ba ang article na ito?</h6>
					<button class="btn btn-outline-success btn-sm rounded-pill px-3 me-2" onclick="sendFeedback(<?php echo $id; ?>, 'up')">
						<i class="fa-regular fa-thumbs-up me-1"></i> Oo
					</button>
					<button class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="sendFeedback(<?php echo $id; ?>, 'down')">
						<i class="fa-regular fa-thumbs-down me-1"></i> Hindi
					</button>
				</div>
				
				<div class="text-end d-none d-md-block">
					 <a href="https://www.facebook.com/groups/magsasakaatmangingisdangmarinduqueno" target="_blank" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm">
						<i class="fa-brands fa-facebook-f me-2"></i> Join our FB Group
					</a>
				</div>
			</div>
		</div>
    </div>
</div>

<style>
    .article-body p { margin-bottom: 1.8rem; color: #2d3436; }
    .article-body blockquote { font-size: 1.25rem; font-style: italic; }
    .rounded-5 { border-radius: 2rem !important; }
    #readingProgress { transition: width 0.1s ease-out; }
    /* Para sa print version */
    @media print { .sticky-top, .btn, .mb-4, hr, .bg-light { display: none !important; } }
</style>

<script>
// Smart Reading Progress Logic
window.onscroll = function() {
    let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
    let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    let scrolled = (winScroll / height) * 100;
    document.getElementById("readingProgress").style.width = scrolled + "%";
};

function sendFeedback(articleId, type) {
    const formData = new FormData();
    formData.append('article_id', articleId);
    formData.append('type', type);

    fetch('save_feedback.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            // Palitan ang content ng feedback box para alam nilang gumana
            document.getElementById('feedback-content').innerHTML = `
                <h6 class="fw-bold mb-0 text-success">
                    <i class="fa-solid fa-circle-check me-2"></i> ${data.message}
                </h6>
            `;
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('May error sa pag-save ng feedback.');
    });
}
</script>

<?php include('includes/footer.php'); ?>