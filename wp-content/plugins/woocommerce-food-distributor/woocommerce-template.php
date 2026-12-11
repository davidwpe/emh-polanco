
<?php

/*
This file manages the design elements to the Product Page
*/

defined( 'ABSPATH' ) || exit;

//Remove Posts Meta and Related Products
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );


/*
Start Suggested Recipes/Posts Section
*/


//Build the Suggested Posts Function
	function woocommerce_suggested_posts() {
	global $product;
			//Get WooCommerce Product Info
			$productSlug = $product->get_slug();
			$the_query = new WP_Query( array( 'category_name' => 'recipe-' . $productSlug ) );

        		//Get Printing!
        		echo("<hr><br><h3>Suggested Recipes</h3><br>");

			// The Loop
			if ( $the_query->have_posts() ) {
    				echo '<ul>';
    				while ( $the_query->have_posts() ) {
        				$the_query->the_post();
					$post_slug = $current_post->post_name;
        				echo "<li><a href='" . get_permalink() . "'>" . get_the_title() . "</a></li>";
    				}
    				echo '</ul>';
			} else {
    				// No posts found
				echo("We're sorry, but it doesn't look like we have anything right now, check back soon!");
			}
			// Restore original Post Data - as per https://developer.wordpress.org/reference/classes/wp_query/
			wp_reset_postdata();

	}

	//Insert Suggested Posts Section
	add_action( 'woocommerce_single_product_summary', 'woocommerce_suggested_posts', 40 );

/*
End Suggested Recipes/Posts Section
*/

/*
Modify Tab Titles
*/

add_filter( 'woocommerce_product_tabs', 'woo_customized_tabs', 98 );
add_filter( 'woocommerce_product_description_heading', '__return_null' );

function woo_customized_tabs( $tabs ) {

	$tabs['reviews']['title'] = __( 'Customer Reviews' );			// Rename the reviews tab
	$tabs['additional_information']['title'] = __( 'Packaging Dimensions' );	// Rename the additional information tab
	$tabs['description']['title'] = __( 'Ingredients' ); //Replace Description with 'Ingredients'
	return $tabs;

}

/*
End Modify Tab Titles
*/

/*
Start Allergens Section
*/

/*Get that sweet sweet tab defined */
add_filter( 'woocommerce_product_tabs', 'woo_allergens_tab' );
function woo_allergens_tab( $tabs ) {

	// Adds the new tab

	$tabs['allergen_tab'] = array(
		'title' 	=> __( 'Allergen Info', 'woocommerce' ),
		'priority' 	=> 10,
		'callback' 	=> 'woo_allergens_tab_content'
	);

	return $tabs;

}

/*Front-End Content */

function woo_allergens_tab_content() {
	/* Get the tags on the page and assign it to the allergenCheck variable (this is for the allergens)*/
	$terms = get_the_terms( $post->ID, 'product_tag' );

	$allergenCheck = array();
	if ( ! empty( $terms ) && ! is_wp_error( $terms ) ){
    		foreach ( $terms as $term ) {
       			 $allergenCheck[] = $term->slug;
    		}
	}
	

	//Bit of Page Design Code + Content Placement
	echo'<link rel="stylesheet" type="text/css" href="/wp-content/plugins/woocommerce-food-distributor/assets/css/public.css">';
	echo'<div class="allergen_row"><div class="allergen_column">';

        echo '<h3>Free From</h3>';

	if (in_array ( "gluten-free", $allergenCheck ) ) {
   		echo "<img src='/wp-content/plugins/woocommerce-food-distributor/assets/img/gluten.png' width='5%'> Gluten Free <br>";
	}
	if (in_array ( "vegan", $allergenCheck ) )  {
		echo "<img src='/wp-content/plugins/woocommerce-food-distributor/assets/img/vegan.png' width='5%'> Vegan Friendly <br>";
	}

	echo '</div><div class="allergen_column">';
	echo '<h3>Allergen Information</h3>';
	echo '</div></div>';
}
/*
End Allergens/Ingredients Section
*/
