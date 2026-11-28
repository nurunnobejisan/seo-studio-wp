(function ($) {
  "use strict";

  $(document).on("click", "#seo-studio-audit-run", function () {
    var $button = $(this);
    var postId = $button.data("post");
    var $nonce = $("#nonce");

    if (!$nonce.length || !postId) {
      return;
    }

    $button.prop("disabled", true).text("Running…");

    $.post(ajaxurl, {
      action: "seo_studio_audit",
      nonce: $nonce.val(),
      post_id: postId,
    })
      .done(function (response) {
        var status = response && response.status ? response.status : "not measured";
        var text = response && response.score !== null && response.score !== undefined
          ? status + " · " + response.score
          : status;
        $button.siblings(".seo-studio-audit-status").remove();
        $button.after($("<p/>", { class: "seo-studio-audit-status", text: text }));
      })
      .fail(function () {
        $button.siblings(".seo-studio-audit-status").remove();
        $button.after(
          $("<p/>", {
            class: "seo-studio-audit-status",
            text: "not measured",
          })
        );
      })
      .always(function () {
        $button.prop("disabled", false).text("Run SEO Studio audit");
      });
  });
})(jQuery);
