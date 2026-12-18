export default function createLegacyApp($: typeof import('jquery')) {
  const equalheight = container => {
    let currentTallest = 0
    let currentRowStart = 0
    const rowDivs = []
    let topPosition = 0
    $(container).each((index, el) => {
      const $el = $(el)
      $el.height('auto')
      topPosition = $el.position().top

      if ($(window).width() > 767) {
        let currentDiv = 0

        if (currentRowStart !== topPosition) {
          for (currentDiv = 0; currentDiv < rowDivs.length; currentDiv++) {
            rowDivs[currentDiv].height(currentTallest)
          }

          rowDivs.length = 0 // empty the array

          currentRowStart = topPosition
          currentTallest = $el.height()
          rowDivs.push($el)
        } else {
          rowDivs.push($el)
          currentTallest = currentTallest < $el.height() ? $el.height() : currentTallest
        }

        for (currentDiv = 0; currentDiv < rowDivs.length; currentDiv++) {
          rowDivs[currentDiv].height(currentTallest)
        }
      }
    })
  }

  const resized = el => {
    const $el = $(el)
    $(window).resize(() => {
      equalheight($el)
    })
  }

  const customModal = el => {
    const $el = $(el)
    $el.appendTo('body')
  }

  const video = el => {
    const $el = $(el)
    $el.on('click', e => {
      $.fancybox({
        href: e.currentTarget.href,
        type: $(e.currentTarget).data('type'),
        padding: 0,
        margin: 50,
        maxWidth: 1280,
        maxHeight: 720,
        fitToView: false,
        width: '90%',
        height: '90%',
      })
      return false
    }) // on
  }

  const checkButton = el => {
    const $el = $(el)
    $($el).on('change', e => {
      const test = $(e.currentTarget).val()

      if (test === 0) {
        $('.block_media').hide()
        $('.block_link').toggle()
      } else if (test === 1) {
        $('.block_media').toggle()
        $('.block_link').hide()
      }
    })
  }

  const externalLinks = () => {
    $(document).on('click', '.external-link', e => {
      window.open($(e.currentTarget).attr('href'))
      return false
    })
  }

  const makeSidebar = options => {
    // Fix containers
    const containers = `${options.container} .container`
    $(options.container).addClass('container  sidebar__container')
    $(containers).removeClass('container  container--thinner').addClass('container--with-sidebar')
    // Handle small screens
    $(options.toggle).on('click', () => {
      $(options.hideable).toggleClass('sidebar-hidden-small')
      $(options.overlay).toggleClass('sidebar__darkened-overlay')
    })
  }

  const carousel = () => {
    $('.carousel-sidenav li').on('click', e => {
      e.preventDefault()
      $('.carousel-sidenav li').each((index, el) => {
        $(el).removeClass('active')
      })
      $(e.currentTarget).addClass('active')
    })
  }

  const skipLinks = () => {
    $('.js-skip-links a').on('focus', () => {
      $('.js-skip-links').addClass('active')
      $('body').css('margin-top', $('.js-skip-links').height())
    })
    $('.js-skip-links a').on('blur', () => {
      $('.js-skip-links').removeClass('active')
      $('body').css('margin-top', '0')
    })
  }

  const appendChildToDOM = content => {
    let element
    let cleanContent

    if (content.match(/<\s*script\s*>.*<\/\s*script\s*>/)) {
      element = document.createElement('script')
      cleanContent = content.replace(/<\s*script\s*>/, '').replace(/<\/\s*script\s*>/, '')
    } else if (content.match(/<\s*noscript\s*>.*<\/\s*noscript\s*>/)) {
      element = document.createElement('div')
      cleanContent = content.replace(/<\s*noscript\s*>/, '').replace(/<\/\s*noscript\s*>/, '')
    } else {
      console.error('Currently not supporting tag different from script and no script.')
      return
    }

    element.innerHTML = cleanContent
    document.body.appendChild(element)
    return element
  }

  const dangerouslyExecuteHtml = scriptText => {
    let newChildren = []

    if (scriptText && scriptText.length > 0) {
      // TODO find a better way to allow user to use double quotes than replacing or encoding
      scriptText = scriptText.replace(/"/g, "'")

      // test if script is pure js or contains html
      if (scriptText[0] === '<') {
        /**
         *    In this case, the script given contains html tags.
         *
         *    For instance: "<script>console.log('toto');</script><noscript><img src='blabla'/></noscript>"
         */
        // separate script and noscript tags
        const matches = scriptText.split(/(?=<\s*noscript\s*>.*<\/\s*noscript\s*>|<\s*script\s*>[^<]*<\/\s*script\s*>)/)
        matches.map(match => {
          newChildren.push(appendChildToDOM(match))
        })
      } else {
        /**
         *    In this case, the script given contains raw javascript.
         *
         *    For instance: "console.log('toto');gtag('register', function);console.log('tata');"
         */
        const script = document.createElement('script')
        script.innerHTML = scriptText
        document.body.appendChild(script)
        newChildren.push(script)
      }

      return newChildren
    }
  }

  return {
    dangerouslyExecuteHtml,
    equalheight,
    resized,
    checkButton,
    video,
    externalLinks,
    makeSidebar,
    carousel,
    customModal,
    skipLinks,
  }
}
