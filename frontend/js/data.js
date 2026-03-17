export const categories = [
    { id: 1, name: "Fruits" },
    { id: 2, name: "Dairy" },
    { id: 3, name: "Bakery" },
    { id: 4, name: "Meat" },
     { id: 5, name: "vegetables" },
      { id: 5, name: "house holds" },
    
];

export const products = [
    { 
        id: 1, 
        name: "Organic Red Apples", 
        description: "Sweet and crunchy organic red apples, freshly picked from local orchards.",
        price: 250, 
        unit: "1 kg",
        category_id: 1, 
        image: "freshfruits.png",
        badge: "On Sale",
        stockStatus: "In Stock"
    },
    { 
        id: 2, 
        name: "Brookside Fresh Milk", 
        description: "High-quality pasteurized whole milk, rich in calcium and essential nutrients.",
        price: 120, 
        unit: "1L",
        category_id: 2, 
        image: "brookside.png",
        badge: "Bestseller",
        stockStatus: "Low Stock"
    },
    { 
        id: 3, 
        name: "Whole Grain Brown Bread", 
        description: "Freshly baked whole grain bread, high in fiber and perfect for a healthy breakfast.",
        price: 90, 
        unit: "400g",
        category_id: 3, 
        image: "bread.png",
        badge: null,
        stockStatus: "In Stock"
    },
    { 
        id: 4, 
        name: "Prime Beef Steak", 
        description: "Tender and juicy prime beef cuts, perfect for grilling or pan-searing.",
        price: 650, 
        unit: "1 kg",
        category_id: 4, 
        image: "meat.png",
        badge: "Organic",
        stockStatus: "Out of Stock"
    }
];
