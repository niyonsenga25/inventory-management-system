        </main> <!-- End of Main Content Area (opened in header.php) -->
    </div> <!-- End of Row (opened in header.php) -->
</div> <!-- End of Container-Fluid (opened in header.php) -->

<!-- ============================================== -->
<!-- UNREAD MESSAGE MODAL SYSTEM                    -->
<!-- ============================================== -->
<?php if ($unread_msg): ?>
    <?php 
        // Set colors based on role
        $header_color = $is_admin ? 'bg-primary' : 'bg-danger'; 
    ?>
    <!-- Modal Wrapper (Static backdrop prevents closing if not admin) -->
    <div class="modal fade" id="unreadMessageModal" tabindex="-1" aria-hidden="true" 
         <?php echo !$is_admin ? 'data-bs-backdrop="static" data-bs-keyboard="false"' : ''; ?>>
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0">
                
                <!-- === YOUR MODAL CODE STARTS HERE === -->
                <div class="modal-header <?php echo $header_color; ?> text-white">
                    <h4 class="modal-title fw-bold">
                        <i class="fas <?php echo $is_admin ? 'fa-envelope' : 'fa-exclamation-circle text-warning'; ?> fa-lg me-2"></i> 
                        <?php echo $is_admin ? 'New Message Received' : 'Important Required Reading'; ?>
                    </h4>
                    <?php if($is_admin): ?>
                        <!-- Only Admin gets the X button to close -->
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    <?php endif; ?>
                </div>

                <div class="modal-body p-4 bg-light">
                    <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                        <p class="mb-0 fs-5">
                            From: <strong><?php echo htmlspecialchars($unread_msg['sender_name']); ?></strong> 
                            <span class="badge bg-secondary ms-2"><?php echo htmlspecialchars($unread_msg['sender_role'] ?? 'User'); ?></span>
                        </p>
                        <p class="text-muted mb-0"><?php echo date('d M Y, h:i A', strtotime($unread_msg['created_at'])); ?></p>
                    </div>
                    
                    <div class="fs-4 text-dark mb-4" style="line-height: 1.6; background: #fff; padding: 15px; border-radius: 8px; border-left: 5px solid #ccc;">
                        <?php echo nl2br(htmlspecialchars($unread_msg['message'])); ?>
                    </div>

                    <!-- Reply Form inside the Modal -->
                    <form method="POST" action="">
                        <input type="hidden" name="message_id" value="<?php echo $unread_msg['id']; ?>">
                        <input type="hidden" name="sender_id" value="<?php echo $unread_msg['sender_id']; ?>">
                        
                        <div class="mb-3">
                            <label class="fw-bold text-muted"><i class="fas fa-reply"></i> Quick Reply (Optional)</label>
                            <textarea name="reply_text" class="form-control border-secondary" rows="3" placeholder="Type your reply here..."></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <?php if(!$is_admin): ?>
                                <span class="text-danger fw-bold"><i class="fas fa-lock"></i> System Locked until acknowledged.</span>
                            <?php else: ?>
                                <span class="text-muted"><i class="fas fa-info-circle"></i> You can close this or reply.</span>
                            <?php endif; ?>
                            
                            <div>
                                <!-- Submit button handles both Just Marking Read AND Replying -->
                                <button type="submit" name="handle_message" class="btn <?php echo $is_admin ? 'btn-primary' : 'btn-success'; ?> btn-lg shadow fw-bold px-4">
                                    <i class="fas fa-paper-plane"></i> Submit & Mark as Read
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                <!-- === YOUR MODAL CODE ENDS HERE === -->
                
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- ============================================== -->
<!-- JAVASCRIPT FILES                               -->
<!-- ============================================== -->

<!-- 1. Bootstrap Bundle JS (REQUIRED for Dropdown Menus and Modals) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- 2. Auto-Show Modal Script -->
<?php if ($unread_msg): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Automatically trigger the modal on page load if there is an unread message
        var myModal = new bootstrap.Modal(document.getElementById('unreadMessageModal'), {
            keyboard: false
        });
        myModal.show();
    });
</script>
<?php endif; ?>

</body>
</html>