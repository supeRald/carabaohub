<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db_connect.php';

// --- UPDATE: Join with users table to get the Author's Name ---
$query = "SELECT n.*, u.full_name as author_name 
          FROM news_articles n 
          LEFT JOIN users u ON n.author_id = u.id 
          ORDER BY n.created_at DESC";
$articles = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>News Management | CarabaoHub Admin</title>
	<link rel="icon" type="image/png" href="../images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --pao-green: #2e7d32; --sidebar-width: 280px; }
        body { background-color: #f4f7f6; font-family: 'Inter', sans-serif; }
        .main-content { margin-left: var(--sidebar-width); padding: 3rem; }
        .rounded-4 { border-radius: 1rem !important; }
        .img-preview-sm { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
    </style>
</head>
<body>

<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="main-content">
	<div class="row mb-5 align-items-end">
		<div class="col-md-8">
			<div class="d-flex align-items-center gap-3 mb-2">
				<div class="d-flex align-items-center justify-content-center rounded-3 shadow-sm" 
					 style="width: 55px; height: 55px; background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important;">
					<i class="fa-solid fa-newspaper text-white fs-4"></i>
				</div>
				<div>
					<h2 class="fw-bold text-dark mb-0">News & Insights</h2>
					<div class="d-flex align-items-center gap-2 mt-1">
						<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2" style="font-size: 0.7rem;">
							<i class="fa-solid fa-pen-nib fa-beat-flash me-1"></i> EDITORIAL LIVE
						</span>
						<p class="text-muted mb-0 small">Manage articles, success stories, and market updates</p>
					</div>
				</div>
			</div>
		</div>

		<div class="col-md-4 text-md-end mt-3 mt-md-0">
			<button class="btn btn-success px-4 py-2 fw-bold rounded-pill shadow-sm border-0 transition-hover" 
					style="background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);"
					onclick="openNewsModal()">
				<i class="fa-solid fa-plus-circle me-2"></i> Write Article
			</button>
		</div>

		<div class="col-12 mt-4">
			<hr style="height: 3px; border: none; background: linear-gradient(90deg, #2e7d32 0%, rgba(46, 125, 50, 0.1) 100%); opacity: 0.3; margin: 0;">
		</div>
	</div>
	
    <div class="container-fluid">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Feature Image</th>
                            <th>Title & Category</th>
                            <th>Author</th> 
							<th>Date Published</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($articles) > 0): ?>
                            <?php foreach($articles as $a): ?>
                            <tr>
                                <td class="ps-4">
                                    <?php if (!empty($a['image_featured'])): ?>
                                        <img src="../<?php echo $a['image_featured']; ?>" class="img-preview-sm border shadow-sm" style="width: 60px; height: 60px; object-fit: cover; border-radius: 10px;">
                                    <?php else: ?>
                                        <div class="bg-light d-flex align-items-center justify-content-center border" style="width: 60px; height: 60px; border-radius: 10px;">
                                            <i class="fa-solid fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($a['title']); ?></div>
                                    <span class="badge bg-success-subtle text-success small"><?php echo $a['category']; ?></span>
                                    <?php if($a['is_featured']): ?>
                                        <span class="badge bg-warning text-dark small"><i class="fa-solid fa-star me-1"></i>Featured</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small fw-bold text-secondary">
                                        <i class="fa-solid fa-user-pen me-1"></i> 
                                        <?php echo htmlspecialchars($a['author_name'] ?? 'System Admin'); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="small text-muted"><?php echo date('M d, Y', strtotime($a['created_at'])); ?></div>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-white border rounded-pill me-2 shadow-sm" onclick="editNews(<?php echo $a['id']; ?>)" title="Edit">
                                        <i class="fa-solid fa-pen text-primary"></i>
                                    </button>
                                    <button class="btn btn-sm btn-white border rounded-pill shadow-sm" onclick="deleteNews(<?php echo $a['id']; ?>)" title="Delete">
                                        <i class="fa-solid fa-trash text-danger"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">No articles found. Click "Write Article" to start.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="newsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white py-3">
                <h5 class="modal-title fw-bold" id="newsModalTitle"><i class="fa-solid fa-pen-nib me-2"></i>New Article</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="newsForm" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="id" id="news_id">
                    
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold small text-uppercase">Article Title</label>
                            <input type="text" name="title" id="news_title" class="form-control form-control-lg rounded-3" placeholder="Enter a catchy title..." required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small text-uppercase">Category</label>
                            <select name="category" id="news_category" class="form-select form-select-lg rounded-3">
                                <option value="Success Story">Success Story</option>
                                <option value="Market Trend">Market Trend</option>
                                <option value="Tech Update">Tech Update</option>
                                <option value="Announcement">Announcement</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold small text-uppercase">Content / Story</label>
                            <textarea name="content" id="news_content" class="form-control rounded-3" rows="8" placeholder="Tell the story here..." required></textarea>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-bold small text-uppercase">Featured Image</label>
                            <input type="file" name="image_featured" class="form-control rounded-3 shadow-sm">
                            <div class="form-text small">Recommended: 1200x600px (JPG, PNG)</div>
                        </div>
                        <div class="col-md-5 d-flex align-items-center">
                            <div class="form-check form-switch bg-light p-3 rounded-3 border w-100">
                                <input class="form-check-input ms-0 me-2" type="checkbox" name="is_featured" id="news_featured" value="1">
                                <label class="form-check-label fw-bold small mb-0" for="news_featured">Pin to Top Story</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-3">
                    <button type="button" class="btn btn-light border px-4 rounded-pill fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-5 rounded-pill fw-bold shadow">
                        <i class="fa-solid fa-paper-plane me-2"></i>Save Article
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const nModal = new bootstrap.Modal(document.getElementById('newsModal'));
    
    // --- 1. OPEN MODAL (RESET FOR NEW) ---
    function openNewsModal() {
        document.getElementById('newsForm').reset();
        document.getElementById('news_id').value = '';
        document.getElementById('newsModalTitle').innerText = 'Write Article';
        nModal.show();
    }

    // --- 2. EDIT NEWS (FETCH DATA) ---
    function editNews(id) {
        fetch(`get_news_item.php?id=${id}`)
            .then(res => res.json())
            .then(data => {
                document.getElementById('news_id').value = data.id;
                document.getElementById('news_title').value = data.title;
                document.getElementById('news_category').value = data.category;
                document.getElementById('news_content').value = data.content;
                document.getElementById('news_featured').checked = (data.is_featured == 1);
                
                document.getElementById('newsModalTitle').innerText = 'Edit Article';
                nModal.show();
            })
            .catch(err => {
                console.error('Error:', err);
                Swal.fire('Error', 'Could not retrieve article data.', 'error');
            });
    }

    // --- 3. SAVE / UPDATE NEWS (AJAX) ---
    document.getElementById('newsForm').addEventListener('submit', function(e) {
        e.preventDefault();

        // Show loading state
        Swal.fire({
            title: 'Processing...',
            text: 'Please wait while we save your article.',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        let formData = new FormData(this);

        fetch('process_news.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    title: 'Success!',
                    text: data.message,
                    icon: 'success',
                    confirmButtonColor: '#2e7d32'
                }).then(() => {
                    location.reload(); // Refresh to see changes
                });
            } else {
                Swal.fire('Error', data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Error', 'Something went wrong on the server.', 'error');
        });
    });

    // --- 4. DELETE NEWS ---
    function deleteNews(id) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This article will be permanently removed!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`process_news.php?action=delete&id=${id}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire('Deleted!', 'The article has been deleted.', 'success')
                            .then(() => location.reload());
                        } else {
                            Swal.fire('Error', 'Failed to delete.', 'error');
                        }
                    });
            }
        });
    }
</script>
</body>
</html>