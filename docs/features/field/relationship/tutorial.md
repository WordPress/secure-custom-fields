# Using the Relationship Field

## Basic Setup

1. Create a new Field Group
2. Add a Relationship field
3. Configure options:
   - Select post types and taxonomies
   - Choose which filters to show
   - Set minimum and maximum posts
   - Choose return format

## Displaying the Field

With the Post Object return format, the field returns an array of posts:

```php
<?php
$related_posts = get_field( 'related_posts' );

if ( $related_posts ) : ?>
    <ul>
    <?php foreach ( $related_posts as $related_post ) : ?>
        <li>
            <a href="<?php echo esc_url( get_permalink( $related_post ) ); ?>">
                <?php echo esc_html( get_the_title( $related_post ) ); ?>
            </a>
        </li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
```

With the Post ID return format, the field returns an array of IDs, which you can pass to the same functions.

## Common Use Cases

1. Related Content
   - Related posts
   - Recommended products
   - Further reading

2. Curated Lists
   - Featured content
   - Team members
   - Resource lists

## Tips

- Limit post types to keep results relevant
- Set a maximum for lists with a fixed layout
- Use Post ID for large lists to avoid loading full posts
- Use bidirectional relationships to keep both sides in sync
