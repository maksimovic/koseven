document.addEventListener('DOMContentLoaded', function()
{
	'use strict';

	function each(selector, callback)
	{
		Array.prototype.forEach.call(document.querySelectorAll(selector), callback);
	}

	function children(element, selector)
	{
		return Array.prototype.filter.call(element.children, function(child)
		{
			return child.matches(selector);
		});
	}

	// Opens or closes an element by animating its height, with the transition set in kodoc.css
	function slide(element, open)
	{
		if (element.kodocFinishSlide)
		{
			element.kodocFinishSlide();
		}

		element.style.display = '';
		var height = element.scrollHeight;

		element.classList.add('kodoc-sliding');
		element.style.height = (open ? 0 : height) + 'px';
		element.getBoundingClientRect();
		element.style.height = (open ? height : 0) + 'px';

		var timer;

		function finish()
		{
			clearTimeout(timer);
			element.removeEventListener('transitionend', ended);
			element.kodocFinishSlide = null;
			element.classList.remove('kodoc-sliding');
			element.style.height = '';
			element.style.display = open ? '' : 'none';
		}

		function ended(event)
		{
			if (event.target === element && event.propertyName === 'height')
			{
				finish();
			}
		}

		element.addEventListener('transitionend', ended);
		timer = setTimeout(finish, parseFloat(getComputedStyle(element).transitionDuration) * 1000 + 50);
		element.kodocFinishSlide = finish;
	}

	function is_open(element)
	{
		return element.style.display !== 'none';
	}

	// Any link that has the current page as its href should be class="current"
	each('a[href]', function(link)
	{
		if (link.getAttribute('href') === window.location.pathname)
		{
			link.classList.add('current');
		}
	});

	// Breadcrumbs from the menu items above the current page
	each('#kodoc-breadcrumb li.last', function(last)
	{
		var topics = Array.prototype.filter.call(document.querySelectorAll('#kodoc-topics li'), function(item)
		{
			return item.querySelector('a.current') !== null;
		}).slice(0, -1);

		topics.forEach(function(item)
		{
			var crumb = document.createElement('li');
			var link = children(item, 'a')[0];
			var label = children(item, 'span:not(.toggle)')[0];

			[link, label].forEach(function(element)
			{
				if (element)
				{
					crumb.appendChild(element.cloneNode(true));
				}
			});

			last.parentNode.insertBefore(crumb, last);
		});
	});

	// Collapsing menus
	each('#kodoc-topics li', function(item)
	{
		if (item.querySelector('li') === null)
			return;

		var menus = children(item, 'ul, ol');
		var toggle = document.createElement('span');
		toggle.className = 'toggle';

		toggle.addEventListener('click', function()
		{
			var open = ! menus.some(is_open);

			menus.forEach(function(menu)
			{
				slide(menu, open);
			});

			toggle.textContent = open ? '–' : '+';
		});

		children(item, 'span').forEach(function(label)
		{
			// Menu without a link
			label.addEventListener('click', function()
			{
				toggle.click();
			});
		});

		if (item.querySelector('a.current') === null)
		{
			menus.forEach(function(menu)
			{
				menu.style.display = 'none';
			});
		}

		toggle.textContent = menus.some(is_open) ? '–' : '+';
		item.insertBefore(toggle, item.firstChild);
	});

	// Show source links

	each('#kodoc-body .method-source', function(source)
	{
		var heading = source.querySelector('h4');
		var code = source.querySelector('pre');

		if ( ! heading || ! code)
			return;

		var wrapper = document.createElement('div');
		wrapper.className = 'kodoc-source';
		wrapper.style.display = 'none';
		code.parentNode.insertBefore(wrapper, code);
		wrapper.appendChild(code);

		var toggle = document.createElement('a');
		toggle.className = 'sourcecode-toggle';
		toggle.textContent = '[show]';
		heading.appendChild(document.createTextNode(' '));
		heading.appendChild(toggle);

		toggle.addEventListener('click', function()
		{
			var open = ! is_open(wrapper);

			toggle.textContent = open ? '[hide]' : '[show]';
			slide(wrapper, open);
		});
	});

	// Filter box on the API index: shows the methods that match, and their classes
	each('#kodoc-api-filter-box', function(box)
	{
		var timeout = null;

		function filter_content()
		{
			var search = box.value;
			var pattern;

			try
			{
				pattern = new RegExp(search, 'i');
			}
			catch (error)
			{
				pattern = new RegExp(search.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'i');
			}

			each('#kodoc-body .class', function(item)
			{
				var matched = false;

				Array.prototype.forEach.call(item.querySelectorAll('.methods li'), function(method)
				{
					var shown = search === '' || pattern.test(method.textContent);

					method.style.display = shown ? '' : 'none';
					matched = matched || shown;
				});

				item.style.display = (search === '' || matched) ? '' : 'none';
			});
		}

		box.addEventListener('input', function()
		{
			clearTimeout(timeout);
			timeout = setTimeout(filter_content, 300);
		});

		filter_content();
		box.focus();
	});

	// "Link to this" link that appears when you hover over a header
	each('#kodoc-body h1[id], #kodoc-body h2[id], #kodoc-body h3[id], #kodoc-body h4[id], #kodoc-body h5[id], #kodoc-body h6[id]', function(heading)
	{
		var link = document.createElement('a');
		link.href = '#' + heading.id;
		link.className = 'permalink';
		link.textContent = 'link to this';
		heading.appendChild(link);
	});
});
