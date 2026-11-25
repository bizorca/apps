<?php
/**
 * Sacred geometry content: Platonic solids, meditation figures, mandala note.
 *
 * Plain data, no dependencies. Pages pass these arrays to the browser with
 * json_encode() so the scripts in public/js/geometry-*.js can show the text:
 *
 *   SacredSolids.mount(el, {elements: ..., solids: <?= json_encode(as_geo_solids()) ?>});
 *   SacredMeditation.mount(el, {figure: 'flower-of-life', figures: <?= json_encode(as_geo_figures()) ?>});
 *
 * Plato quotations are from Benjamin Jowett's translation of the Timaeus
 * (1871, public domain), checked against the MIT Internet Classics Archive
 * text. Sources are listed in docs/SOURCES-geometry.md.
 */

/**
 * The five Platonic solids, keyed by element ('Fire', 'Earth', 'Air', 'Water',
 * 'Cosmos'). Counts are faces, edges, and vertices; V - E + F = 2 for each.
 */
function as_geo_solids(): array
{
    return [
        'Fire' => [
            'key' => 'tetrahedron',
            'name' => 'Tetrahedron',
            'element' => 'Fire',
            'faces' => 4,
            'edges' => 6,
            'vertices' => 4,
            'face_shape' => 'triangle',
            'reasoning' => 'Plato gave fire the tetrahedron, the four-sided pyramid, because it is the smallest, lightest, and sharpest of the solids. It has the fewest faces and the most pointed corners, so it can cut and pierce its way into everything around it, which is exactly what fire does to wood or to your hand. Fewer faces also means it rolls and moves most easily, and fire never sits still.',
            'meaning' => 'Fire in a chart is drive, courage, and enthusiasm. It is the part of you that starts things, takes the risk, and warms a room. Plenty of fire gives spark and confidence; too much can burn out or run over people. Little fire often means you need a reason or a push before you act.',
            'quote' => 'Let it be agreed, then, both according to strict reason and according to probability, that the pyramid is the solid which is the original element and seed of fire.',
            'citation' => 'Plato, Timaeus 56b (Jowett translation)',
        ],
        'Earth' => [
            'key' => 'cube',
            'name' => 'Cube',
            'element' => 'Earth',
            'faces' => 6,
            'edges' => 12,
            'vertices' => 8,
            'face_shape' => 'square',
            'reasoning' => 'Plato gave earth the cube because it is the hardest solid to move. It sits flat on a square face and stays put, like soil and stone. It is also the only solid made of squares instead of triangles, which is why Plato said earth alone never turns into the other three elements.',
            'meaning' => 'Earth in a chart is practicality, patience, and the body. It is how you build, save, care for things, and finish what you start. Plenty of earth gives steadiness and common sense; too much can get stuck or stubborn. Little earth often shows up as trouble with routines, money, or follow-through.',
            'quote' => 'To earth, then, let us assign the cubical form; for earth is the most immoveable of the four and the most plastic of all bodies, and that which has the most stable bases must of necessity be of such a nature.',
            'citation' => 'Plato, Timaeus 55d-e (Jowett translation)',
        ],
        'Air' => [
            'key' => 'octahedron',
            'name' => 'Octahedron',
            'element' => 'Air',
            'faces' => 8,
            'edges' => 12,
            'vertices' => 6,
            'face_shape' => 'triangle',
            'reasoning' => 'Plato gave air the octahedron, eight triangles meeting in two pyramids base to base. It sits in the middle of his ranking: bigger, blunter, and slower than fire, but lighter and quicker than water. That in-between nature is why Plato thought air could be made from fire and could break down into water, the way mist rises and rain falls.',
            'meaning' => 'Air in a chart is thought, talk, and connection. It is how you make sense of things, trade ideas, and relate to other people. Plenty of air gives curiosity and perspective; too much can live in the head and skip the feelings. Little air often means you know things in your gut before you can put them into words.',
            'quote' => 'Also we assign the smallest body to fire, and the greatest to water, and the intermediate in size to air.',
            'citation' => 'Plato, Timaeus 56a (Jowett translation)',
        ],
        'Water' => [
            'key' => 'icosahedron',
            'name' => 'Icosahedron',
            'element' => 'Water',
            'faces' => 20,
            'edges' => 30,
            'vertices' => 12,
            'face_shape' => 'triangle',
            'reasoning' => 'Plato gave water the icosahedron, twenty triangles, the largest and roundest of the triangle-faced solids. Its corners are so blunt that it almost rolls like a ball, so its particles slide past one another the way water flows and pours. Being the biggest and least sharp, it is the slowest of the three triangle elements.',
            'meaning' => 'Water in a chart is feeling, empathy, and intuition. It is how you sense what others need, remember, and bond. Plenty of water gives compassion and depth; too much can get flooded by moods, yours or other people\'s. Little water often means feelings come out sideways, or late, or only with the people you trust most.',
            'quote' => 'To water we assign that one of the remaining forms which is the least moveable; and the most moveable of them to fire; and to air that which is intermediate.',
            'citation' => 'Plato, Timaeus 56a (Jowett translation)',
        ],
        'Cosmos' => [
            'key' => 'dodecahedron',
            'name' => 'Dodecahedron',
            'element' => 'Cosmos',
            'faces' => 12,
            'edges' => 30,
            'vertices' => 20,
            'face_shape' => 'pentagon',
            'reasoning' => 'The fifth solid, twelve pentagons, is the one Plato did not give to an element. He says only that the god used it for the whole universe, probably because it is the closest of the five to a sphere, and the sphere was his shape for the cosmos. Later writers tied it to a fifth element, the aether of the heavens, an idea that comes from Aristotle rather than Plato. Kepler, in 1596, nested all five solids between the orbits of the six planets he knew and believed he had found the plan of the solar system.',
            'meaning' => 'Here it stands for the whole chart: all twelve signs and every element together, which happens to match the dodecahedron\'s twelve faces. No one is only their strongest element. The dodecahedron is a reminder that the mix is the person.',
            'quote' => 'There was yet a fifth combination which God used in the delineation of the universe.',
            'citation' => 'Plato, Timaeus 55c (Jowett translation)',
        ],
    ];
}

/**
 * The meditation figures, keyed by the slug SacredMeditation uses. The steps
 * must stay in the same order and number as the drawing steps in
 * public/js/geometry-meditation.js (it falls back to its own copy if the
 * count differs).
 */
function as_geo_figures(): array
{
    return [
        'vesica-piscis' => [
            'name' => 'Vesica Piscis',
            'summary' => 'Two circles, each passing through the center of the other.',
            'steps' => [
                'Draw a straight line. Call its ends A and B.',
                'Set the compass point on A, open it to B, and draw a circle.',
                'Move the point to B, keep the same opening, and draw a second circle.',
                'Join the top crossing point to A and to B. You have drawn an equilateral triangle, the first proposition in Euclid.',
                'The almond-shaped overlap of the two circles is the vesica piscis.',
            ],
            'history' => [
                'This is the opening move of Euclid\'s Elements, written around 300 BCE. Book I, Proposition 1 asks how to build an equilateral triangle on a given line, and the answer is these two circles: Each passes through the other\'s center, and the point where they cross is the third corner of the triangle.',
                'The name is Latin for "fish bladder," a medieval name for the almond shape where the circles overlap. Christian art used it for the mandorla, the frame of light around Christ or Mary, and Gothic builders drew their pointed arches with exactly this pair of circles.',
            ],
            'modern_note' => 'Claims that the vesica piscis encodes a hidden "womb of creation" or the square roots of 2, 3, and 5 in some mystical sense are modern. The geometry is real (the lens is √3 times as tall as it is wide); the cosmic meaning came later.',
        ],
        'seed-of-life' => [
            'name' => 'Seed of Life',
            'summary' => 'Seven equal circles: one in the middle, six around it.',
            'steps' => [
                'Draw one circle.',
                'Put the compass point anywhere on that circle and draw a second circle the same size.',
                'Move the point to where the circles cross and draw again. Keep walking around.',
                'Six circles now ring the first. Draw a larger circle around them all.',
            ],
            'history' => [
                'With one opening of the compass, the six outer circles land exactly in place, because the radius of a circle steps around its edge exactly six times. That fact is why a hexagon fits perfectly inside a circle, and it was known to every ancient builder with a rope and two stakes.',
                'The six-petal rosette inside these circles is one of the most widespread designs in the world. It appears on Roman altars, Byzantine and medieval stonework, Scandinavian folk carving, and the "daisy wheel" marks cut into old English and American barns and church doors, often as protection against bad luck.',
            ],
            'modern_note' => 'The name "Seed of Life" is modern. It comes from New Age books of the late 20th century, which also introduced the idea that the seven circles stand for the seven days of creation.',
        ],
        'flower-of-life' => [
            'name' => 'Flower of Life',
            'summary' => 'Nineteen overlapping circles on a six-sided grid.',
            'steps' => [
                'Begin with one circle.',
                'Walk the compass around it to make six more. That is the Seed of Life.',
                'Set the point on each outer crossing and draw six more circles.',
                'Do the same at the next row of crossings: six more, nineteen circles in all.',
                'Two rings around the outside frame the Flower of Life.',
            ],
            'history' => [
                'The pattern of overlapping circles is old. A carved stone threshold from an Assyrian palace of the 7th century BCE, now in the British Museum, carries a closely related pattern of overlapping circles, and the full grid shows up in Roman mosaics, medieval manuscripts, and church floors.',
                'The most famous examples are drawn in red ochre on granite pillars of the Osireion, the building behind the Temple of Seti I at Abydos in Egypt. Their age is uncertain. They are drawn rather than carved, and they are probably far later than the temple, possibly from the Greek or Roman period. Leonardo da Vinci drew the pattern many times in his notebooks (the Codex Atlanticus), working out the geometry of its petals.',
            ],
            'modern_note' => 'The name "Flower of Life" and most of the claims made for it date from the 20th century, popularized by Drunvalo Melchizedek\'s books in the 1990s. Ancient Egyptians did not call it that, and no ancient source says it holds the blueprint of creation.',
        ],
        'metatrons-cube' => [
            'name' => 'Metatron\'s Cube',
            'summary' => 'Thirteen circles and the seventy-eight lines that join their centers.',
            'steps' => [
                'Draw one circle in the center.',
                'Draw six circles of the same size around it, each just touching it.',
                'Draw six more circles beyond those, on the same lines out from the center. Thirteen circles in all.',
                'Join the outer six centers into a hexagon, then do the same with the inner six.',
                'Now connect every center to every other center. Seventy-eight lines in all.',
                'Look for the cube: a hexagon with three lines meeting in the middle.',
            ],
            'history' => [
                'Metatron is an angel in Jewish mystical writing, especially the book called 3 Enoch (around the 5th or 6th century CE), where he is the heavenly scribe. Nothing in those texts describes this figure; the name was attached to the drawing much later.',
                'The thirteen centers and their lines hold flat views of several Platonic solids. You can find the cube, the octahedron, and the two interlocking tetrahedra of the star tetrahedron drawn exactly in the lines. The icosahedron and dodecahedron are often said to be in there too, but drawing them takes extra points that the thirteen circles do not supply.',
            ],
            'modern_note' => 'As a named figure, "Metatron\'s Cube" is modern, from 20th-century occult and New Age writing. The geometry inside it is genuine; the angel connection is a later layer.',
        ],
        'golden-spiral' => [
            'name' => 'Golden Spiral',
            'summary' => 'A golden rectangle, divided into squares, with a quarter circle in each.',
            'steps' => [
                'Draw a square.',
                'Find the middle of the bottom side and draw a line from there to the top corner on the far side.',
                'Set the compass on that midpoint, open it to the corner, and swing an arc down to the extended base line.',
                'Close the long rectangle. Its sides are in the golden ratio, about 1 to 1.618.',
                'Cut a square from what is left over, then another from what remains. Each leftover piece is a smaller golden rectangle.',
                'Draw a quarter circle in each square. Together they make the golden spiral.',
            ],
            'history' => [
                'Euclid defined this proportion around 300 BCE and called it dividing a line in "extreme and mean ratio" (Elements, Book VI, Definition 3): The whole line is to the longer part as the longer part is to the shorter. He used it to build the pentagon, the dodecahedron, and the icosahedron.',
                'In 1509 the friar and mathematician Luca Pacioli published De Divina Proportione, "On the Divine Proportion," with drawings of the solids by his friend Leonardo da Vinci. The name "golden section" arrived much later, in Germany in the 1830s, and the Greek letter φ (phi) for it was first used around 1909.',
            ],
            'modern_note' => 'This spiral is made of quarter circles, so it is a close approximation of a true logarithmic spiral, not the real thing. Popular claims that the nautilus shell, the Parthenon, or the Mona Lisa follow the golden ratio do not hold up when measured.',
        ],
    ];
}

/** The plain statement shown with the personal mandala. */
function as_geo_mandala_note(): array
{
    return [
        'title' => 'About your mandala',
        'paragraphs' => [
            'This mandala is a modern design generated from your birth chart. It is not a traditional practice. Mandalas come from Hindu and Buddhist ritual art, where each one follows strict rules and carries specific religious meaning; this is a geometric portrait inspired by that idea, nothing more.',
            'Here is how it is built. The twelve large petals are the twelve signs, colored by their element, and the stronger an element is in your chart, the richer its color. The small jewels on the inner ring are your planets at their exact zodiac degrees. The lines between them are your closest aspects (within 4 degrees, or 6 for the Sun and Moon, and no more than twelve): Trines draw triangles, squares draw squares, oppositions cut straight across the middle, and sextiles trace a hexagon. Conjunctions are small rings where two planets sit together. The whole wheel is turned so your Ascendant sits at the left, the way a chart is drawn.',
            'The same birth data always makes the same mandala, so you can come back to it, print it, or color it in.',
        ],
    ];
}
