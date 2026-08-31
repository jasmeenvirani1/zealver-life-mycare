jQuery(document).ready(function($) {
  $(document).on('click', '.request-details, .partnerships-menu', function() {
    const clickSource = $(this).data('source');

    // Delay slightly to ensure form is rendered
    setTimeout(() => {
      const $hiddenInput = $('input[name="form_fields[click_source]"]');
      if ($hiddenInput.length) {
        $hiddenInput.val(clickSource || 'Unknown');
      }
    }, 100); // small delay to allow for rendering
  });
	

	const menu = $('.partnerships-menu');
	if(menu.length){
	menu.attr('data-source','Partnerships');
	}
	
	
// 	Read more toggle
	
	  $('.read-more').each(function() {
    var fullText = $(this).text().trim();
    var words = fullText.split(/\s+/);

    if (words.length > 10) {
      var visibleText = words.slice(0, 10).join(' ');
      var hiddenText = words.slice(10).join(' ');

      var html = `
        ${visibleText}
        <span class="more-text" style="display: none;"> ${hiddenText}</span><br>
        <a href="#" class="toggle-read-more" style="color: #fff;"> (...Read More)</a>
      `;

      $(this).html(html);
    }
  });

  $(document).on('click', '.toggle-read-more', function(e) {
    e.preventDefault();
    var $this = $(this);
    var $moreText = $this.siblings('.more-text');

    if ($moreText.is(':visible')) {
      $moreText.slideUp();
      $this.text('(...Read More)');
    } else {
      $moreText.slideDown();
      $this.text('(Read Less)');
    }
  });

	
});


