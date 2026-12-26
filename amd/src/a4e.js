/**
 * Apps4EFL module.
 *
 * @package mod_wordcards
 * @author  Justin Hunt - poodll.com
 * (based on Paul Raine's APPs 4 EFL)
 */

define([
  'jquery',
  'core/log',
  'core/ajax',
  'mod_wordcards/flip',
  'mod_wordcards/textfit',
  'core/templates',
  'mod_wordcards/pollyhelper',
], function($, log, Ajax, flip, textFit, templates, polly) {

  var a4e = {

    face: true,

    register_events: function() {
      log.debug("register_events within a4e.js");
    },

    init_audio: function(token, region, owner, cloudpoodllurl){

      log.debug("a4e.js: initializing audio ");

        //Init Polly TTS
        polly.init(token, region, owner, cloudpoodllurl);

        //play what was returned in polly.fetch_polly_url (callback)
        polly.onnewpollyurl = function(theurl) {
            var theplayer = $("#poodll_vocabplayer");
            theplayer.attr('src', theurl);
            theplayer[0].play();
        };

        var playonclick = function(e) {

              //if its a keydown event, only play if its enter or space
              if(e.type==='keydown' && e.keyCode!==13 && e.keyCode!==32){
                return;
              }

              e.preventDefault();
              e.stopPropagation();

              var theplayer = $("#poodll_vocabplayer");

              //if we have model audio use that, otherwise TTS
              var audiourl=$(this).attr('data-modelaudio');
              if(audiourl && (audiourl.indexOf('http:')===0 ||audiourl.indexOf('https:')===0)){
                theplayer.attr('src', audiourl);
                theplayer[0].play();
              }else{
                polly.fetch_polly_url($(this).attr('data-tts'), 'text', $(this).attr('data-ttsvoice'));
              }
            }

        //register button event handlers to play audio
        //flip cards / icons on learn cards / icons in vocab list / icons in learn list / icons in speech cards
        //self select icons
      var selectors = '.a4e-flashcards-container .play-tts';
      selectors += ', .definitions-container .definition-play-tts';
      // The one sided learn card sits in the carousel, which is outside .definitions-container, and
      // it carries no id of its own, so it needs naming here or its word never plays.
      selectors += ', .wc-onesided-card-inner .definition-play-tts';
      selectors += ', #speech-container .wordcards-speechcards-speaker-icon';
      selectors += ', .mod_wordcards_matching_frontbtn';
      selectors += ', .model-sentence-play-tts';
      selectors += ', .wc-steps-say';
      selectors += ', #card-audio';
      selectors += ', .selfselect-container .term-play-tts, .selfselect-container .model-sentence-play-tts';  
      $(document.body).on('click', selectors, playonclick);
      $(document.body).on('keydown', selectors, playonclick);

        //cards on learn page
      $('span.model-sentence-play-tts, #card-audio').on('click',playonclick );
      $('span.model-sentence-play-tts, #card-audio').on('keydown',playonclick );
    },

    progress_dots: function(results, terms) {

      var code = "";
      terms.forEach(function(o, i) {
        var color = "#E6E9FD";
        var icon = "fa-square";
        if (results[i] !== undefined) {
          if (results[i].points) {
            color = "#74DC72";
            icon = "fa-check-square";
          } else {
            color = "#FB6363";
            icon = "fa-window-close";
          }
        }
        code += '<i style="color:' + color + ';" class="fa ' + icon + '"></i>';
      });

      $("#wordcards-progress-dots").html(code);

    },

    shuffle: function(a) {
      var j, x, i;
      for (i = a.length; i; i -= 1) {
        j = Math.floor(Math.random() * i);
        x = a[i - 1];
        a[i - 1] = a[j];
        a[j] = x;
      }
    },
    pretty_print_secs: function(time) {
      var minutes = Math.floor(time / 60);
      var seconds = time - minutes * 60;
      return a4e.str_pad_left(minutes, '0', 2) + ':' + a4e.str_pad_left(seconds, '0', 2);
    },

    list_selfselect: function(target, terms) {

      //template data
      var tdata = [];
      tdata['terms'] = terms;
      templates.render('mod_wordcards/selfselect', tdata).then(
        function(html, js) {
          $(target).html(html);
        }
      );

    },

    list_vocab: function(target, terms, frontfaceflip) {

      //template data
      var tdata = [];
      tdata['terms'] = terms;
      templates.render('mod_wordcards/vocablist', tdata).then(
        function(html, js) {
          $(target).html(html);

          var cards = $(".a4e-flashcards-container .a4e-card");
          var faces = $(".a4e-flashcards-container .wordcards_cardtext");

          setTimeout(function() {
            cards.flip({axis:'x'});
            textFit(faces, {
              multiLine: true,
              maxFontSize: 50,
              alignHoriz: true,
              alignVert: true
            });
          }, 100);

          $('.a4e-flashcards-container .mod_wordcards_matching_frontbtn').on('click', function() {
            $(".a4e-flashcards-container .a4e-card").flip(a4e.face);
            $(".a4e-flashcards-container .a4e-card").attr('aria-pressed', a4e.face.toString());
            a4e.face = !a4e.face;
          });

          //keyboard access: flip a focused card with Enter or Space
          $('.a4e-flashcards-container').on('keydown', '.a4e-card', function(e) {
            //let the browser's native activation handle inner buttons (e.g. play-tts)
            if ($(e.target).closest('button').length) {
              return;
            }
            if (e.key === "Enter" || e.key === " ") {
              e.preventDefault();
              $(this).trigger('click');
            }
          });

          //keep aria-pressed in sync for both mouse and keyboard flips
          $('.a4e-flashcards-container').on('click', '.a4e-card', function() {
            var pressed = $(this).attr('aria-pressed') === "true";
            $(this).attr('aria-pressed', (!pressed).toString());
          });

        }
      );

    },
    calc_total_points: function(results) {
      var total = 0;
      $.each(results, function(i, o) {
        if (o.points != undefined) {
          total += o.points;
        }
      });
      return total;
    },
    basic_feedback: function(results) {

      var total = 0;
      var total_time = 0;

      $.each(results, function(i, o) {
        if (o.time != null) {
          total_time += o.time;
        }
        if (o.points != undefined) {
          total += o.points;
        }
      });
      var code = "<div class='a4e-basic_feedback'><h2>";
      code += "<i class='fa fa-trophy'></i> " + total + " points";
      if (total_time != 0) {
        code += "<hr/><i class='fa fa-clock-o'></i> " + a4e.pretty_print_secs(total_time)
      };
      code += "</h2></div>";
      return code;

    },
    detailed_feedback: function(results) {

      var code = "<div style='text-align:center;'>",
        color;

      $.each(results, function(i, o) {

        color = "";

        if (o.points > 0) {
          color = "a4e-correct";
        } else {
          color = "a4e-incorrect";
        }

        code += "<div class='a4e-detailed_feedback_div " + color + "'>";
        code += "<h3 style='margin-bottom:10px;margin-top:5px;'>" + (i + 1) + "</h3>";
        $.each(o, function(k, v) {
          if (k == "time") {
            code += "<p><strong>" + a4e.ucfirst(k) + "</strong>:<br/>" + a4e.pretty_print_secs(v) + "</p>";
          } else {
            code += "<p><strong>" + a4e.ucfirst(k) + "</strong>:<br/>" + (v == "" ? "N/A" : v) + "</p>";
          }
        });
        code += "</div>";
      });

      code += "</div>";

      return code;

    },

    str_pad_left: function(string, pad, length) {
      return (new Array(length + 1).join(pad) + string).slice(-length);
    },

    ucfirst: function(str) {
      str += ''
      var f = str.charAt(0).toUpperCase()
      return f + str.substr(1)
    }

  };

  return a4e;

});