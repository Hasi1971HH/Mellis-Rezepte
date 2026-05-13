import {
  mysqlTable,
  varchar,
  text,
  int,
  tinyint,
  timestamp,
  primaryKey,
  index,
} from "drizzle-orm/mysql-core";

export const recipes = mysqlTable("recipes", {
  id: varchar("id", { length: 36 }).primaryKey(),
  title: varchar("title", { length: 255 }).notNull(),
  description: text("description"),
  category: varchar("category", { length: 100 }),
  servings: int("servings"),
  prepTimeMin: int("prep_time_min"),
  cookTimeMin: int("cook_time_min"),
  source: varchar("source", { length: 500 }),
  notes: text("notes"),
  createdAt: timestamp("created_at").notNull().defaultNow(),
  updatedAt: timestamp("updated_at").notNull().defaultNow().onUpdateNow(),
});

export const ingredients = mysqlTable(
  "ingredients",
  {
    id: varchar("id", { length: 36 }).primaryKey(),
    recipeId: varchar("recipe_id", { length: 36 }).notNull(),
    sortOrder: int("sort_order").notNull().default(0),
    amount: varchar("amount", { length: 100 }),
    unit: varchar("unit", { length: 50 }),
    name: varchar("name", { length: 255 }).notNull(),
    note: varchar("note", { length: 500 }),
  },
  (t) => [index("ingredients_recipe_id_idx").on(t.recipeId)]
);

export const steps = mysqlTable(
  "steps",
  {
    id: varchar("id", { length: 36 }).primaryKey(),
    recipeId: varchar("recipe_id", { length: 36 }).notNull(),
    sortOrder: int("sort_order").notNull().default(0),
    description: text("description").notNull(),
  },
  (t) => [index("steps_recipe_id_idx").on(t.recipeId)]
);

export const tags = mysqlTable("tags", {
  id: varchar("id", { length: 36 }).primaryKey(),
  name: varchar("name", { length: 100 }).notNull().unique(),
});

export const recipeTags = mysqlTable(
  "recipe_tags",
  {
    recipeId: varchar("recipe_id", { length: 36 }).notNull(),
    tagId: varchar("tag_id", { length: 36 }).notNull(),
  },
  (t) => [primaryKey({ columns: [t.recipeId, t.tagId] })]
);

export const photos = mysqlTable(
  "photos",
  {
    id: varchar("id", { length: 36 }).primaryKey(),
    recipeId: varchar("recipe_id", { length: 36 }).notNull(),
    filename: varchar("filename", { length: 500 }).notNull(),
    isCover: tinyint("is_cover").notNull().default(0),
    sortOrder: int("sort_order").notNull().default(0),
    createdAt: timestamp("created_at").notNull().defaultNow(),
  },
  (t) => [index("photos_recipe_id_idx").on(t.recipeId)]
);

export type Recipe = typeof recipes.$inferSelect;
export type NewRecipe = typeof recipes.$inferInsert;
export type Ingredient = typeof ingredients.$inferSelect;
export type Step = typeof steps.$inferSelect;
export type Tag = typeof tags.$inferSelect;
export type Photo = typeof photos.$inferSelect;
