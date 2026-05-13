import {
  Document,
  Page,
  Text,
  View,
  StyleSheet,
  Font,
} from "@react-pdf/renderer";
import type { RecipeWithDetails } from "@/lib/db/recipes";
import { formatTime, totalTime } from "@/lib/utils";

Font.register({
  family: "Helvetica",
  fonts: [{ src: "Helvetica" }, { src: "Helvetica-Bold", fontWeight: "bold" }],
});

const styles = StyleSheet.create({
  page: {
    fontFamily: "Helvetica",
    fontSize: 11,
    paddingTop: 50,
    paddingBottom: 65,
    paddingHorizontal: 50,
    color: "#1a1a1a",
  },
  title: {
    fontSize: 24,
    fontWeight: "bold",
    marginBottom: 6,
    color: "#c2440e",
  },
  category: {
    fontSize: 10,
    color: "#737373",
    marginBottom: 12,
    textTransform: "uppercase",
    letterSpacing: 1,
  },
  description: {
    fontSize: 11,
    color: "#444",
    marginBottom: 16,
    lineHeight: 1.5,
  },
  metaRow: {
    flexDirection: "row",
    gap: 20,
    marginBottom: 20,
    paddingBottom: 12,
    borderBottomColor: "#e5e5e0",
    borderBottomWidth: 1,
  },
  metaItem: {
    flexDirection: "column",
  },
  metaLabel: {
    fontSize: 9,
    color: "#737373",
    textTransform: "uppercase",
    letterSpacing: 0.5,
    marginBottom: 2,
  },
  metaValue: {
    fontSize: 11,
    fontWeight: "bold",
  },
  sectionTitle: {
    fontSize: 13,
    fontWeight: "bold",
    marginBottom: 8,
    marginTop: 16,
    color: "#c2440e",
  },
  ingredient: {
    flexDirection: "row",
    marginBottom: 4,
    gap: 8,
  },
  ingredientAmount: {
    width: 80,
    fontSize: 11,
    color: "#444",
    textAlign: "right",
  },
  ingredientName: {
    flex: 1,
    fontSize: 11,
  },
  step: {
    flexDirection: "row",
    marginBottom: 10,
    gap: 10,
  },
  stepNumber: {
    width: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: "#c2440e",
    color: "white",
    fontSize: 10,
    fontWeight: "bold",
    textAlign: "center",
    paddingTop: 4,
  },
  stepText: {
    flex: 1,
    fontSize: 11,
    lineHeight: 1.5,
    paddingTop: 2,
  },
  notes: {
    backgroundColor: "#f5f5f0",
    padding: 12,
    borderRadius: 4,
    marginTop: 8,
  },
  notesText: {
    fontSize: 10,
    color: "#444",
    lineHeight: 1.5,
  },
  footer: {
    position: "absolute",
    bottom: 30,
    left: 50,
    right: 50,
    textAlign: "center",
    fontSize: 9,
    color: "#aaa",
    borderTopColor: "#e5e5e0",
    borderTopWidth: 1,
    paddingTop: 8,
  },
});

interface RecipePdfProps {
  recipe: RecipeWithDetails;
}

export function RecipePdf({ recipe }: RecipePdfProps) {
  const total = totalTime(recipe.prepTimeMin, recipe.cookTimeMin);

  return (
    <Document>
      <Page size="A4" style={styles.page}>
        <Text style={styles.title}>{recipe.title}</Text>
        {recipe.category && (
          <Text style={styles.category}>{recipe.category}</Text>
        )}
        {recipe.description && (
          <Text style={styles.description}>{recipe.description}</Text>
        )}

        <View style={styles.metaRow}>
          {recipe.servings && (
            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Portionen</Text>
              <Text style={styles.metaValue}>{recipe.servings}</Text>
            </View>
          )}
          {recipe.prepTimeMin && (
            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Vorbereitung</Text>
              <Text style={styles.metaValue}>
                {formatTime(recipe.prepTimeMin)}
              </Text>
            </View>
          )}
          {recipe.cookTimeMin && (
            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Kochen</Text>
              <Text style={styles.metaValue}>
                {formatTime(recipe.cookTimeMin)}
              </Text>
            </View>
          )}
          {total > 0 && (
            <View style={styles.metaItem}>
              <Text style={styles.metaLabel}>Gesamt</Text>
              <Text style={styles.metaValue}>{formatTime(total)}</Text>
            </View>
          )}
        </View>

        {recipe.ingredients.length > 0 && (
          <>
            <Text style={styles.sectionTitle}>Zutaten</Text>
            {recipe.ingredients.map((ing) => (
              <View key={ing.id} style={styles.ingredient}>
                <Text style={styles.ingredientAmount}>
                  {[ing.amount, ing.unit].filter(Boolean).join(" ")}
                </Text>
                <Text style={styles.ingredientName}>
                  {ing.name}
                  {ing.note ? ` (${ing.note})` : ""}
                </Text>
              </View>
            ))}
          </>
        )}

        {recipe.steps.length > 0 && (
          <>
            <Text style={styles.sectionTitle}>Zubereitung</Text>
            {recipe.steps.map((step, i) => (
              <View key={step.id} style={styles.step}>
                <Text style={styles.stepNumber}>{i + 1}</Text>
                <Text style={styles.stepText}>{step.description}</Text>
              </View>
            ))}
          </>
        )}

        {recipe.notes && (
          <>
            <Text style={styles.sectionTitle}>Notizen</Text>
            <View style={styles.notes}>
              <Text style={styles.notesText}>{recipe.notes}</Text>
            </View>
          </>
        )}

        <Text style={styles.footer}>Mellis Rezepte</Text>
      </Page>
    </Document>
  );
}
